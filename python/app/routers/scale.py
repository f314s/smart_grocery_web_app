"""POST /scale-recipe — scale a recipe for `people` and price it.

Flow (plan §5):
1. Look up the recipe by slug (404 if missing).
2. Join recipe_ingredients to products in sort order.
3. For each ingredient, apply the scaling mode -> quantity_in_base_unit.
4. Price each row via `pricing.aggregate_total`.
5. Format quantities via `formatting.format_quantity`.
6. Return the per-row breakdown + Estimated total.
"""
from __future__ import annotations

from typing import List

from fastapi import APIRouter, Depends, HTTPException, status
from sqlalchemy import text
from sqlalchemy.orm import Session

from app.db import get_db
from app.formatting import format_quantity
from app.pricing import PricingRow, aggregate_total
from app.scaling import ScalingMode, scale_quantity, scaling_factor
from app.schemas import (
    ScaleRecipeRequest,
    ScaleRecipeResponse,
    ScaledIngredient,
)

router = APIRouter(tags=["recipes"])


_RECIPE_INGREDIENTS_SQL = text(
    """
    SELECT
      ri.recipe_id,
      ri.product_id,
      ri.quantity_in_base_unit,
      ri.scaling_mode,
      ri.sort_order,
      p.name_en,
      p.base_unit,
      p.price_bdt,
      p.price_unit
    FROM recipe_ingredients ri
    JOIN products p ON p.id = ri.product_id
    WHERE ri.recipe_id = :recipe_id
    ORDER BY ri.sort_order ASC
    """
)


@router.post(
    "/scale-recipe",
    response_model=ScaleRecipeResponse,
    status_code=status.HTTP_200_OK,
)
def scale_recipe(
    payload: ScaleRecipeRequest,
    db: Session = Depends(get_db),
) -> ScaleRecipeResponse:
    # 1. recipe by slug
    recipe_row = db.execute(
        text("SELECT id, slug, base_servings FROM recipes WHERE slug = :slug"),
        {"slug": payload.recipe_slug},
    ).first()
    if recipe_row is None:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail=f"recipe not found: {payload.recipe_slug}",
        )

    factor = scaling_factor(payload.people, int(recipe_row.base_servings))

    # 2. joined ingredients
    ingredient_rows = db.execute(
        _RECIPE_INGREDIENTS_SQL, {"recipe_id": int(recipe_row.id)}
    ).all()
    if not ingredient_rows:
        # Empty recipe: still 200, but with no rows and total 0.
        return ScaleRecipeResponse(
            recipe_slug=payload.recipe_slug,
            people=payload.people,
            base_servings=int(recipe_row.base_servings),
            ingredients=[],
            estimated_total_bdt=0.0,
        )

    # 3. scale + 4. price
    pricing_inputs: List[PricingRow] = []
    for row in ingredient_rows:
        scaled = scale_quantity(
            float(row.quantity_in_base_unit),
            ScalingMode(row.scaling_mode),
            factor,
        )
        pricing_inputs.append(
            PricingRow(
                quantity_in_base_unit=scaled,
                price_bdt=float(row.price_bdt),
                price_unit=str(row.price_unit),
                base_unit=str(row.base_unit),
            )
        )
    pricing = aggregate_total(pricing_inputs)

    # 5. format + 6. shape response
    ingredients: List[ScaledIngredient] = []
    for row, priced in zip(ingredient_rows, pricing.rows):
        ingredients.append(
            ScaledIngredient(
                product_id=int(row.product_id),
                name_en=str(row.name_en),
                base_unit=str(row.base_unit),  # type: ignore[arg-type]
                quantity_in_base_unit=priced.quantity_in_base_unit,
                quantity_display=format_quantity(
                    priced.quantity_in_base_unit, str(row.base_unit)
                ),
                price_bdt_per_base_unit=priced.price_bdt_per_base_unit,
                line_total_bdt=priced.line_total_bdt,
            )
        )

    return ScaleRecipeResponse(
        recipe_slug=payload.recipe_slug,
        people=payload.people,
        base_servings=int(recipe_row.base_servings),
        ingredients=ingredients,
        estimated_total_bdt=pricing.grand_total_bdt,
    )