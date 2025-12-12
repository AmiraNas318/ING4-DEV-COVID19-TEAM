"""Central symptom catalog exposed via the public API."""
from typing import Dict, List

SymptomCatalog = Dict[str, List[str]]

# These allowed values mirror the categorical ranges extracted from the dataset
# (Task 187 requirements). Downstream clients can render dropdowns or validation
# rules straight from this payload.
SYMPTOM_CATALOG: SymptomCatalog = {
    "pregnant": ["yes", "no", "unknown"],
    "diabetes": ["yes", "no", "unknown"],
    "copd": ["yes", "no", "unknown"],
    "asthma": ["yes", "no", "unknown"],
    "inmsupr": ["yes", "no", "unknown"],
    "hipertension": ["yes", "no", "unknown"],
    "other_disease": ["yes", "no", "unknown"],
    "cardiovascular": ["yes", "no", "unknown"],
    "obesity": ["yes", "no", "unknown"],
    "renal_chronic": ["yes", "no", "unknown"],
    "tobacco": ["yes", "no", "unknown"],
}


def get_symptom_catalog() -> SymptomCatalog:
    """Expose a shallow copy of the catalog so it can be served by the API."""
    return {key: list(values) for key, values in SYMPTOM_CATALOG.items()}
