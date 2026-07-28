"""Pydantic v2 request/response models for the FastAPI boundary.

These are the *wire* types — no raw dicts cross the router boundary.
The pure modules (`scaling`, `pricing`, `formatting`) use their own
plain dataclasses and are not coupled to Pydantic.
"""
from __future__ import annotations

from typing import List, Literal, Optional

from pydantic import BaseModel, ConfigDict, Field


# --- shared enums (kept as Literal for Pydantic v2 ergonomics) ---

BaseUnit = Literal["g", "ml", "pc", "pk"]
PriceUnit = Literal["g", "kg", "ml", "L", "pc", "pk"]
ScalingMode = Literal["linear", "fixed", "step"]


# --- /scale-recipe ---

class ScaleRecipeRequest(BaseModel):
    model_config = ConfigDict(extra="forbid")

    recipe_slug: str = Field(..., min_length=1)
    people: int = Field(..., ge=1, description="Number of people to serve")


class ScaledIngredient(BaseModel):
    product_id: int
    name_en: str
    base_unit: BaseUnit
    quantity_in_base_unit: float
    quantity_display: str
    price_bdt_per_base_unit: float
    line_total_bdt: float


class ScaleRecipeResponse(BaseModel):
    recipe_slug: str
    people: int
    base_servings: int
    ingredients: List[ScaledIngredient]
    estimated_total_bdt: float


# --- /price-quick-list ---

class QuickListItem(BaseModel):
    model_config = ConfigDict(extra="forbid")

    product_id: int
    quantity: float = Field(..., ge=0)
    unit: PriceUnit


class QuickListRequest(BaseModel):
    model_config = ConfigDict(extra="forbid")

    items: List[QuickListItem] = Field(..., min_length=1)


class QuickListRow(BaseModel):
    product_id: int
    name_en: str
    base_unit: BaseUnit
    quantity_in_base_unit: float
    quantity_display: str
    price_bdt_per_base_unit: float
    line_total_bdt: float


class QuickListResponse(BaseModel):
    rows: List[QuickListRow]
    estimated_total_bdt: float


# --- /health ---

class HealthResponse(BaseModel):
    status: Literal["ok"] = "ok"


# --- error envelope ---

class ErrorDetail(BaseModel):
    detail: str


# --- internal row DTO used by routers (not exposed directly) ---

class ProductRow(BaseModel):
    """A product row as loaded from MySQL — kept internal; routers
    convert to ScaledIngredient / QuickListRow before responding."""
    model_config = ConfigDict(from_attributes=True)

    id: int
    name_en: str
    base_unit: BaseUnit
    price_bdt: float
    price_unit: PriceUnit


class RecipeIngredientRow(BaseModel):
    """A recipe_ingredients row joined with its product, as returned by
    SQL. Used internally by the /scale-recipe router."""
    model_config = ConfigDict(from_attributes=True)

    recipe_id: int
    product_id: int
    quantity_in_base_unit: float
    scaling_mode: ScalingMode
    sort_order: int
    name_en: str
    base_unit: BaseUnit
    price_bdt: float
    price_unit: PriceUnit