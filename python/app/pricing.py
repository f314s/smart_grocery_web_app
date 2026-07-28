"""Pure pricing aggregation.

`price_bdt` in the products table is per `price_unit`. The price_unit
may differ from `base_unit` (e.g., price_unit = `kg`, base_unit = `g`),
so we convert: 1 kg = 1000 g, 1 L = 1000 ml; pc/pk are 1:1.

Aggregation sums per-row totals and emits a grand total.
"""
from __future__ import annotations

from dataclasses import dataclass
from typing import Iterable, List


# Conversion factor from a unit (g, kg, ml, L, pc, pk) to its base
# counterpart (g, g, ml, ml, pc, pk). 1 kg = 1000 g; 1 L = 1000 ml.
# pc/pk stand alone.
_TO_BASE_FACTOR = {
    "g": 1,
    "kg": 1000,
    "ml": 1,
    "L": 1000,
    "pc": 1,
    "pk": 1,
}


@dataclass(frozen=True)
class PricingRow:
    quantity_in_base_unit: float
    price_bdt: float
    price_unit: str  # the unit the price is expressed in
    base_unit: str   # the product's base unit

    def __post_init__(self) -> None:
        if self.price_bdt < 0:
            raise ValueError(f"price_bdt must be >= 0, got {self.price_bdt}")


@dataclass(frozen=True)
class PricedRow:
    quantity_in_base_unit: float
    price_bdt_per_base_unit: float
    line_total_bdt: float


@dataclass(frozen=True)
class PricingResult:
    rows: List[PricedRow]
    grand_total_bdt: float


def convert_to_base(quantity: float, unit: str, base_unit: str) -> float:
    """Convert a quantity expressed in `unit` into `base_unit`.

    Raises ValueError on unsupported units or unit/base pairs that
    don't share a base (e.g., `kg` -> base `ml`).
    """
    if unit not in _TO_BASE_FACTOR:
        raise ValueError(f"unsupported unit: {unit!r}")
    # Lightweight pairing check: ensure the unit belongs to the same
    # family as the requested base (mass -> g, volume -> ml, count -> pc/pk).
    family = {"g": "g", "kg": "g", "ml": "ml", "L": "ml", "pc": "pc", "pk": "pk"}
    if family[unit] != base_unit:
        raise ValueError(
            f"cannot convert from {unit!r} to base {base_unit!r}"
        )
    return quantity * _TO_BASE_FACTOR[unit]


def price_per_base_unit(price_bdt: float, price_unit: str) -> float:
    """Return BDT per one unit of the product's BASE unit.

    The product's base unit for a `(g, kg)` pair is `g`; for
    `(ml, L)` is `ml`; pc/pk stand alone.
    """
    if price_unit not in _TO_BASE_FACTOR:
        raise ValueError(f"unsupported price_unit: {price_unit!r}")
    return price_bdt / _TO_BASE_FACTOR[price_unit]


def aggregate_total(rows: Iterable[PricingRow]) -> PricingResult:
    """Compute per-row totals and a grand total."""
    priced: List[PricedRow] = []
    grand = 0.0
    for row in rows:
        per_base = price_per_base_unit(row.price_bdt, row.price_unit)
        line_total = row.quantity_in_base_unit * per_base
        priced.append(
            PricedRow(
                quantity_in_base_unit=row.quantity_in_base_unit,
                price_bdt_per_base_unit=per_base,
                line_total_bdt=line_total,
            )
        )
        grand += line_total
    return PricingResult(rows=priced, grand_total_bdt=grand)
