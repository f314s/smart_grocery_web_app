"""Pure scaling logic for recipe ingredients.

Three modes (plan §5):
- linear: quantity = base * factor
- fixed:  quantity = base   (no scaling)
- step:   quantity = ceil(base * factor)

This module is intentionally FastAPI- and SQLAlchemy-free so it can be
unit-tested in isolation.
"""
from __future__ import annotations

import enum
import math


class ScalingMode(str, enum.Enum):
    LINEAR = "linear"
    FIXED = "fixed"
    STEP = "step"


def scaling_factor(people: int, base_servings: int) -> float:
    """Return the multiplicative factor used to scale a recipe.

    Raises ValueError if either input is non-positive — a recipe with
    `base_servings <= 0` or a request for `people <= 0` is nonsense and
    should not silently produce a 0.
    """
    if people <= 0:
        raise ValueError(f"people must be positive, got {people}")
    if base_servings <= 0:
        raise ValueError(f"base_servings must be positive, got {base_servings}")
    return people / base_servings


def scale_quantity(base: float, mode: ScalingMode, factor: float) -> float:
    """Apply a scaling mode to a base quantity.

    Returns a float so that downstream pricing and formatting can work
    with uniform numerics; the schema's DECIMAL columns round at the
    persistence layer.
    """
    if base < 0:
        raise ValueError(f"base quantity must be >= 0, got {base}")
    if factor < 0:
        raise ValueError(f"factor must be >= 0, got {factor}")

    if mode is ScalingMode.LINEAR:
        return base * factor
    if mode is ScalingMode.FIXED:
        return base
    if mode is ScalingMode.STEP:
        # ceil(base * factor) — round up so we never under-purchase.
        return float(math.ceil(base * factor))

    # Defensive: enum exhaustiveness.
    raise ValueError(f"unknown scaling mode: {mode!r}")
