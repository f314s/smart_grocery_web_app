"""Tests for scaling.py.

The scaling module is pure: it applies a per-ingredient scaling mode
(`linear`, `fixed`, `step`) to a base quantity given a factor.

Spec from plan §5:
- linear:  quantity = base * factor
- fixed:   quantity = base          (no scaling)
- step:    quantity = ceil(base * factor)
"""
from __future__ import annotations

import pytest

from app.scaling import ScalingMode, scale_quantity


class TestLinearScaling:
    def test_base_servings_factor_one_returns_base(self) -> None:
        assert scale_quantity(2.0, ScalingMode.LINEAR, 1.0) == 2.0

    def test_double_servings_doubles_quantity(self) -> None:
        assert scale_quantity(2.0, ScalingMode.LINEAR, 2.0) == 4.0

    def test_half_servings_halves_quantity(self) -> None:
        assert scale_quantity(10.0, ScalingMode.LINEAR, 0.5) == 5.0

    def test_three_sixths_servings(self) -> None:
        # e.g. base_servings=4, people=6 -> factor=1.5
        assert scale_quantity(2.0, ScalingMode.LINEAR, 1.5) == 3.0

    def test_factor_zero_collapses_quantity(self) -> None:
        assert scale_quantity(5.0, ScalingMode.LINEAR, 0.0) == 0.0

    def test_fractional_base_unit(self) -> None:
        # 0.4 g base scaled x1 stays 0.4
        assert scale_quantity(0.4, ScalingMode.LINEAR, 1.0) == 0.4


class TestFixedScaling:
    def test_stays_constant_under_scaling(self) -> None:
        assert scale_quantity(1.0, ScalingMode.FIXED, 4.0) == 1.0

    def test_stays_constant_at_base(self) -> None:
        assert scale_quantity(3.0, ScalingMode.FIXED, 1.0) == 3.0

    def test_fixed_ignores_factor_below_one(self) -> None:
        # even halving servings does not reduce fixed ingredients
        assert scale_quantity(2.0, ScalingMode.FIXED, 0.5) == 2.0


class TestStepScaling:
    def test_rounds_up_fractional_value(self) -> None:
        # 2.3 -> 3 (ceil)
        assert scale_quantity(2.3, ScalingMode.STEP, 1.0) == 3.0

    def test_passes_through_whole_numbers(self) -> None:
        assert scale_quantity(4.0, ScalingMode.STEP, 1.0) == 4.0

    def test_step_after_scaling_ceil(self) -> None:
        # base=2, factor=1.5 -> 3.0 (already whole); base=2, factor=1.4 -> 2.8 -> 3
        assert scale_quantity(2.0, ScalingMode.STEP, 1.5) == 3.0
        assert scale_quantity(2.0, ScalingMode.STEP, 1.4) == 3.0

    def test_step_does_not_shrink_below_base(self) -> None:
        # factor < 1: 5 * 0.5 = 2.5 -> 3 (ceil)
        assert scale_quantity(5.0, ScalingMode.STEP, 0.5) == 3.0


class TestScalingFactorComputation:
    """Test the helper that derives a factor from people and base_servings."""

    def test_factor_is_people_over_base(self) -> None:
        from app.scaling import scaling_factor

        assert scaling_factor(people=6, base_servings=4) == 1.5

    def test_factor_equal_base_servings(self) -> None:
        from app.scaling import scaling_factor

        assert scaling_factor(people=4, base_servings=4) == 1.0

    def test_factor_more_people(self) -> None:
        from app.scaling import scaling_factor

        assert scaling_factor(people=8, base_servings=4) == 2.0


class TestScalingInputValidation:
    def test_negative_quantity_raises(self) -> None:
        with pytest.raises(ValueError):
            scale_quantity(-1.0, ScalingMode.LINEAR, 1.0)

    def test_negative_factor_raises(self) -> None:
        with pytest.raises(ValueError):
            scale_quantity(1.0, ScalingMode.LINEAR, -1.0)

    def test_zero_base_servings_raises(self) -> None:
        from app.scaling import scaling_factor

        with pytest.raises(ValueError):
            scaling_factor(people=4, base_servings=0)

    def test_zero_people_raises(self) -> None:
        from app.scaling import scaling_factor

        with pytest.raises(ValueError):
            scaling_factor(people=0, base_servings=4)
