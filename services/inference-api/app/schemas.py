"""Strict HTTP schema; model feature order remains owned by the inference package."""
from __future__ import annotations

from typing import Annotated, Any
import math

from pydantic import BaseModel, BeforeValidator, ConfigDict, Field


def finite_number(value: Any) -> float:
    if isinstance(value, bool) or not isinstance(value, (int, float)):
        raise ValueError("A finite JSON number is required")
    number = float(value)
    if not math.isfinite(number):
        raise ValueError("A finite JSON number is required")
    return number


Number = Annotated[float, BeforeValidator(finite_number)]


class Scenario(BaseModel):
    model_config = ConfigDict(extra="forbid")

    u235_enrichment_wt_percent: Number
    fuel_temperature_K: Number
    moderator_temperature_K: Number
    coolant_pressure_MPa: Number
    elemental_boron_ppm: Number
    pin_pitch_cm: Number
    pellet_radius_cm: Number
    insertion_percent: Number


class PredictRequest(BaseModel):
    model_config = ConfigDict(extra="forbid")
    scenario: Scenario


class PredictResponse(BaseModel):
    keff: float
    raw_normalized_kappa_fission_zyx: list[list[list[float]]]
    field_shape_zyx: tuple[int, int, int] = (20, 17, 17)
    package_version: str
    status: str
    uncertainty: None = None
    domain_of_applicability: None = None
    physical_acceptance: None = None
    notes: list[str] = Field(default_factory=lambda: [
        "Raw field may contain negative voxels; no clipping, masking or renormalization was applied.",
        "Uncertainty, applicability domain and physical acceptance have not been validated.",
    ])
