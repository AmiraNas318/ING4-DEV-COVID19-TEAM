from typing import Any, Dict, Optional

# Dummy rule definitions; expand as needed.
def evaluate_rules(patient: Dict[str, Any]) -> Dict[str, Any]:
    """
    Evaluate simple heuristic rules and return a decision payload.
    Expected keys: age, pneumonia, icu, intubed, patient_type.
    """
    age = int(patient.get("age", 0))
    pneumonia = int(patient.get("pneumonia", 99))
    icu = int(patient.get("icu", 99))
    intubed = int(patient.get("intubed", 99))
    patient_type = int(patient.get("patient_type", 0))

    # Rule 1: Critical care markers -> auto-classify as high risk (1)
    if icu == 1 or intubed == 1:
        return {
            "rule_id": "ICU_OR_INTUBATED",
            "decision": "AUTO_CLASSIFY",
            "suggested_classification": 1,
            "message": "Critical care detected; auto-classifying as high risk.",
        }

    # Rule 2: Elderly with pneumonia -> request AI confirmation
    if pneumonia == 1 and age >= 65:
        return {
            "rule_id": "ELDERLY_WITH_PNEUMONIA",
            "decision": "REQUEST_AI",
            "suggested_classification": None,
            "message": "Elderly patient with pneumonia; please request AI support.",
        }

    # Rule 3: Stable, at home, no pneumonia -> no action
    if patient_type == 1 and pneumonia == 2 and icu in (2, 97) and intubed in (2, 97):
        return {
            "rule_id": "STABLE_AT_HOME",
            "decision": "NO_ACTION",
            "suggested_classification": None,
            "message": "No concerning markers detected; proceed with manual review.",
        }

    # Default: fallback to AI
    return {
        "rule_id": "FALLBACK_REQUEST_AI",
        "decision": "REQUEST_AI",
        "suggested_classification": None,
        "message": "No specific rule matched; please request AI support.",
    }
