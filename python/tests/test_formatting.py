"""Tests for formatting.py.

Display formatting rules (plan §5):
- `g` >= 1000 -> `kg` with 1 decimal (`1000 g -> "1 kg"`, `1500 g -> "1.5 kg"`);
  else `g`, integer if whole, else up to 1 decimal.
- `ml` >= 1000 -> `L` with 1 decimal; else `ml`.
- `pc` and `pk` always whole-number >= 1.
- Sub-1 display (`0.4 g`) preserved, not silently zeroed.
"""
from __future__ import annotations

import pytest

from app.formatting import format_quantity


class TestGramsFormatting:
    def test_sub_one_gram_preserved(self) -> None:
        # 0.4 g must NOT be rounded to 0 g
        assert format_quantity(0.4, "g") == "0.4 g"

    def test_just_below_one_kg_uses_g(self) -> None:
        assert format_quantity(950, "g") == "950 g"

    def test_exactly_one_kg_uses_kg_no_decimal(self) -> None:
        # 1000 g -> 1.0 kg but the .0 should be stripped
        assert format_quantity(1000, "g") == "1 kg"

    def test_1500_grams_renders_as_1_5_kg(self) -> None:
        assert format_quantity(1500, "g") == "1.5 kg"

    def test_2345_grams_renders_as_2_3_kg(self) -> None:
        # 2.345 -> 1 decimal -> 2.3 (rounded), spec says "up to 1 decimal"
        assert format_quantity(2345, "g") == "2.3 kg"

    def test_whole_grams_stay_g(self) -> None:
        assert format_quantity(500, "g") == "500 g"


class TestMillilitresFormatting:
    def test_sub_one_litre_uses_ml(self) -> None:
        assert format_quantity(999, "ml") == "999 ml"

    def test_exactly_one_litre(self) -> None:
        assert format_quantity(1000, "ml") == "1 L"

    def test_one_point_five_litres(self) -> None:
        assert format_quantity(1500, "ml") == "1.5 L"


class TestPieceAndPackFormatting:
    def test_pc_whole(self) -> None:
        assert format_quantity(2, "pc") == "2 pc"

    def test_pk_whole(self) -> None:
        assert format_quantity(5, "pk") == "5 pk"

    def test_pc_decimal_rounds_up_to_whole(self) -> None:
        # Spec: pc/pk always whole-number >= 1. We round up so the display
        # never silently drops to 0.
        assert format_quantity(0.4, "pc") == "1 pc"

    def test_pk_decimal_rounds_up_to_whole(self) -> None:
        assert format_quantity(2.3, "pk") == "3 pk"


class TestFormattingInputValidation:
    @pytest.mark.parametrize("unit", ["kg", "L", "tbsp", "cup", ""])
    def test_disallowed_base_units_rejected(self, unit: str) -> None:
        with pytest.raises(ValueError):
            format_quantity(1.0, unit)


class TestFormattingDoesNotSilentlyZero:
    @pytest.mark.parametrize(
        "qty,unit,expected",
        [
            (0.4, "g", "0.4 g"),
            (0.5, "g", "0.5 g"),
            (0.05, "g", "0.1 g"),
        ],
    )
    def test_sub_unit_quantities_visible(self, qty: float, unit: str, expected: str) -> None:
        assert format_quantity(qty, unit) == expected
