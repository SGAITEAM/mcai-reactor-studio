"""Explicit v2 HTTP contract; v1 schemas remain unchanged."""
from pydantic import BaseModel, ConfigDict, StrictBool

from .schemas import Scenario


class PredictRequestV2(BaseModel):
    model_config = ConfigDict(extra="forbid")
    scenario: Scenario
    include_processed: StrictBool = False


class ComponentPercentiles(BaseModel):
    k_model_disagreement: float
    field_model_disagreement: float
    mean_5_train_distance: float


class RiskIndicators(BaseModel):
    k_model_disagreement: float
    field_model_disagreement: float
    mean_5_train_distance: float
    keff_risk_percentile: float
    field_risk_percentile: float
    component_percentiles: ComponentPercentiles
    risk_status: str


class FeatureDomainInformation(BaseModel):
    outside_observed_development_features: list[str]
    warning: str


class PredictResponseV2(BaseModel):
    keff: float
    raw_normalized_kappa_fission_zyx: list[list[list[float]]]
    postprocessed_nonnegative_normalized_kappa_fission_zyx: list[list[list[float]]] | None = None
    field_shape_zyx: tuple[int, int, int] = (20, 17, 17)
    package_version: str
    model_version: str
    status: str
    negative_voxel_count: int
    negative_magnitude: float
    risk_indicators: RiskIndicators
    feature_domain_information: FeatureDomainInformation
    uncertainty: None = None
    domain_of_applicability: None = None
    physical_acceptance: str
