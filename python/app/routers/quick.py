"""POST /price-quick-list — price a user-supplied list of items.

The user supplies a quantity and a unit (`g`, `kg`, `ml`, `L`, `pc`, `pk`).
We convert the input unit to the product's base unit, then price per
base unit.
"""
from __future__ import annotations

from typing import Dict, List

from fastapi import APIRouter, Depends, HTTPException, status
from sqlalchemy import bindparam, text
from sqlalchemy.orm import Session

from app.db import get_db
from app.formatting import format_quantity
from app.pricing import PricingRow, aggregate_total, convert_to_base
from app.schemas import (
    QuickListRequest,
    QuickListResponse,
    QuickListRow,
)

router = APIRouter(tags=["quick-list"])


_PRODUCTS_BY_ID_SQL = text(
    """
    SELECT id, name_en, base_unit, price_bdt, price_unit
    FROM products
    WHERE id IN :ids
    """
).bindparams(bindparam("ids", expanding=True))


@router.post(
    "/price-quick-list",
    response_model=QuickListResponse,
    status_code=status.HTTP_200_OK,
)
def price_quick_list(
    payload: QuickListRequest,
    db: Session = Depends(get_db),
) -> QuickListResponse:
    requested_ids = [item.product_id for item in payload.items]
    # SQLAlchemy `expanding=True` requires a non-empty sequence.
    if not requested_ids:
        rows = []
    else:
        rows = db.execute(_PRODUCTS_BY_ID_SQL, {"ids": requested_ids}).all()

    by_id: Dict[int, object] = {int(r.id): r for r in rows}

    # Build inputs in the user-supplied order. Missing products -> 404.
    ordered_inputs: List[tuple[int, PricingRow]] = []
    for item in payload.items:
        row = by_id.get(item.product_id)
        if row is None:
            raise HTTPException(
                status_code=status.HTTP_404_NOT_FOUND,
                detail=f"product not found: {item.product_id}",
            )
        base_unit = str(row.base_unit)
        converted = convert_to_base(item.quantity, item.unit, base_unit)
        ordered_inputs.append(
            (
                item.product_id,
                PricingRow(
                    quantity_in_base_unit=converted,
                    price_bdt=float(row.price_bdt),
                    price_unit=str(row.price_unit),
                    base_unit=base_unit,
                ),
            )
        )

    priced = aggregate_total([p for _, p in ordered_inputs])

    response_rows: List[QuickListRow] = []
    for (pid, _input_row), priced_row in zip(ordered_inputs, priced.rows):
        original_row = by_id[pid]
        response_rows.append(
            QuickListRow(
                product_id=pid,
                name_en=str(original_row.name_en),
                base_unit=str(original_row.base_unit),  # type: ignore[arg-type]
                quantity_in_base_unit=priced_row.quantity_in_base_unit,
                quantity_display=format_quantity(
                    priced_row.quantity_in_base_unit, str(original_row.base_unit)
                ),
                price_bdt_per_base_unit=priced_row.price_bdt_per_base_unit,
                line_total_bdt=priced_row.line_total_bdt,
            )
        )

    return QuickListResponse(
        rows=response_rows,
        estimated_total_bdt=priced.grand_total_bdt,
    )