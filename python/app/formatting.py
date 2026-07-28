"""Pure display formatting for quantities.

Display rules (plan §5):
- g >= 1000 -> kg with up to 1 decimal, trailing .0 stripped
- ml >= 1000 -> L with up to 1 decimal, trailing .0 stripped
- pc / pk always whole-number >= 1 (ceil so 0.4 pc -> 1 pc, 2.3 pk -> 3 pk)
- sub-1 g/ml preserved (`0.4 g` not `0 g`)
"""
from __future__ import annotations

import math

# Only the four canonical units are accepted at the formatter seam.
_ALLOWED_UNITS = {"g", "ml", "pc", "pk"}


def _strip_trailing_zero(s: str) -> str:
    """Strip a trailing `.0` from a numeric string like '1.0' -> '1'."""
    if s.endswith(".0"):
        return s[:-2]
    return s


def _format_up_to_one_decimal(value: float) -> str:
    """Round to 1 decimal place; strip trailing zero when integer."""
    rounded = round(value, 1)
    if rounded == int(rounded):
        return str(int(rounded))
    # round to 1 dp, strip extra zero if any (e.g. 1.50 -> 1.5)
    text = f"{rounded:.1f}"
    return text


def format_quantity(quantity: float, unit: str) -> str:
    """Render a quantity for display.

    Returns a human-readable string with a unit suffix. Raises ValueError
    for unsupported units so callers fail loud rather than emit garbage
    like ``'1.0 tbsp'``.
    """
    if unit not in _ALLOWED_UNITS:
        raise ValueError(f"unsupported display unit: {unit!r}")
    if quantity < 0:
        raise ValueError(f"quantity must be >= 0, got {quantity}")

    if unit == "g":
        if quantity >= 1000:
            kg = quantity / 1000
            return f"{_format_up_to_one_decimal(kg)} kg"
        return f"{_format_up_to_one_decimal(quantity)} g"

    if unit == "ml":
        if quantity >= 1000:
            litres = quantity / 1000
            return f"{_format_up_to_one_decimal(litres)} L"
        return f"{_format_up_to_one_decimal(quantity)} ml"

    # pc / pk: always whole-number >= 1. Ceil so we never silently drop
    # a fractional input to 0 — you'd rather buy 1 pc than 0 pc.
    whole = max(1, math.ceil(quantity))
    return f"{whole} {unit}"
