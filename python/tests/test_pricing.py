"""Tests for pricing.py.

Pricing is pure: take an iterable of rows (each with quantity_in_base_unit,
price_bdt, price_unit) and return per-row totals + grand total.

Unit conversion rules (plan §5):
- `g` and `kg` group under base `g`:  1 kg = 1000 g.
- `ml` and `L` group under base `ml`: 1 L = 1000 ml.
- `pc` and `pk` are 1:1 base conversion.
"""
from __future__ import annotations

import pytest

from app.pricing import (
    PricingRow,
    aggregate_total,
    convert_to_base,
    price_per_base_unit,
)


def _row(quantity: float, price_bdt: float, price_unit: str, base_unit: str):
    """Convenience helper for building rows."""
    return PricingRow(
        quantity_in_base_unit=quantity,
        price_bdt=price_bdt,
        price_unit=price_unit,
        base_unit=base_unit,
    )


class TestConvertToBase:
    def test_kg_to_base_g(self) -> None:
        assert convert_to_base(1.0, "kg", "g") == 1000.0

    def test_kg_2_5_to_base_g(self) -> None:
        assert convert_to_base(2.5, "kg", "g") == 2500.0

    def test_g_to_base_g_passthrough(self) -> None:
        assert convert_to_base(950.0, "g", "g") == 950.0

    def test_l_to_base_ml(self) -> None:
        assert convert_to_base(1.5, "L", "ml") == 1500.0

    def test_ml_to_base_ml_passthrough(self) -> None:
        assert convert_to_base(999.0, "ml", "ml") == 999.0

    def test_pc_to_base_pc(self) -> None:
        assert convert_to_base(3.0, "pc", "pc") == 3.0

    def test_pk_to_base_pk(self) -> None:
        assert convert_to_base(2.0, "pk", "pk") == 2.0


class TestPricePerBaseUnit:
    def test_kg_input_means_price_per_kg(self) -> None:
        # price_bdt=200 per kg -> per base g = 200/1000 = 0.2
        assert price_per_base_unit(price_bdt=200.0, price_unit="kg") == pytest.approx(0.2)

    def test_g_input_means_price_per_g(self) -> None:
        # price_bdt=2 per g -> 2 per base g
        assert price_per_base_unit(price_bdt=2.0, price_unit="g") == pytest.approx(2.0)

    def test_l_input_means_price_per_l(self) -> None:
        # 150 BDT per L -> 0.15 per ml
        assert price_per_base_unit(price_bdt=150.0, price_unit="L") == pytest.approx(0.15)

    def test_pc_input(self) -> None:
        assert price_per_base_unit(price_bdt=12.0, price_unit="pc") == pytest.approx(12.0)


class TestAggregateTotal:
    def test_single_row(self) -> None:
        rows = [_row(quantity=500.0, price_bdt=0.1, price_unit="g", base_unit="g")]
        result = aggregate_total(rows)
        assert len(result.rows) == 1
        assert result.rows[0].line_total_bdt == pytest.approx(50.0)
        assert result.grand_total_bdt == pytest.approx(50.0)

    def test_multiple_rows_sum(self) -> None:
        rows = [
            _row(quantity=500.0, price_bdt=0.1, price_unit="g", base_unit="g"),
            _row(quantity=2000.0, price_bdt=80.0, price_unit="kg", base_unit="g"),
            _row(quantity=1500.0, price_bdt=120.0, price_unit="L", base_unit="ml"),
        ]
        # row 1: 500g * 0.1 BDT/g = 50
        # row 2: 2000g * (80/1000) BDT/g = 160
        # row 3: 1500ml * (120/1000) BDT/ml = 180
        # total = 390
        result = aggregate_total(rows)
        assert result.rows[0].line_total_bdt == pytest.approx(50.0)
        assert result.rows[1].line_total_bdt == pytest.approx(160.0)
        assert result.rows[2].line_total_bdt == pytest.approx(180.0)
        assert result.grand_total_bdt == pytest.approx(390.0)

    def test_integer_pricing_no_drift(self) -> None:
        rows = [_row(quantity=3.0, price_bdt=15.0, price_unit="pc", base_unit="pc")]
        result = aggregate_total(rows)
        assert result.grand_total_bdt == pytest.approx(45.0)


class TestPricingInputValidation:
    def test_negative_price_raises(self) -> None:
        with pytest.raises(ValueError):
            aggregate_total([_row(quantity=1.0, price_bdt=-5.0, price_unit="g", base_unit="g")])

    def test_zero_quantity_allowed(self) -> None:
        # Pricing a 0-quantity row should just produce 0 — useful for fixed
        # ingredients that don't scale and shouldn't accidentally round-trip.
        rows = [_row(quantity=0.0, price_bdt=100.0, price_unit="kg", base_unit="g")]
        result = aggregate_total(rows)
        assert result.grand_total_bdt == pytest.approx(0.0)
