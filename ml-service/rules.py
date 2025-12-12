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

    # Rule 0: Very elderly -> auto high risk
    if age >= 80:
        return {
            "rule_id": "VERY_ELDERLY",
            "decision": "AUTO_CLASSIFY",
            "suggested_classification": 1,
            "message": "Age >= 80; auto-classifying as high risk.",
        }

    # Rule 1: Critical care markers -> auto-classify as high risk (1)
    if icu == 1 or intubed == 1:
        return {
            "rule_id": "ICU_OR_INTUBATED",
            "decision": "AUTO_CLASSIFY",
            "suggested_classification": 1,
            "message": "Critical care detected; auto-classifying as high risk.",
        }

    # Rule 2: Elderly with pneumonia -> request AI confirmation (suggest high risk)
    if pneumonia == 1 and age >= 65:
        return {
            "rule_id": "ELDERLY_WITH_PNEUMONIA",
            "decision": "REQUEST_AI",
            "suggested_classification": 1,
            "message": "Elderly patient with pneumonia; please request AI support.",
        }

    # Rule 3: Young, no pneumonia, no critical care -> auto low risk
    if age <= 20 and pneumonia == 2 and icu in (2, 97) and intubed in (2, 97):
        return {
            "rule_id": "YOUNG_NO_PNEUMONIA",
            "decision": "AUTO_CLASSIFY",
            "suggested_classification": 0,
            "message": "Young patient without pneumonia or critical care; auto-classifying as low risk.",
        }

    # Rule 4: Stable, at home, no pneumonia -> no action (suggest low risk)
    if patient_type == 1 and pneumonia == 2 and icu in (2, 97) and intubed in (2, 97):
        return {
            "rule_id": "STABLE_AT_HOME",
            "decision": "NO_ACTION",
            "suggested_classification": 0,
            "message": "No concerning markers detected; proceed with manual review.",
        }

    # Rule 5: Pneumonia reported, not in ICU/intubated -> request AI (lean high)
    if pneumonia == 1 and icu in (2, 97) and intubed in (2, 97):
        return {
            "rule_id": "PNEUMONIA_NO_CRITICAL_CARE",
            "decision": "REQUEST_AI",
            "suggested_classification": 1,
            "message": "Pneumonia without critical care; request AI assessment.",
        }

    # Rule 6: Middle-aged pneumonia without critical care -> request AI (lean high)
    if 40 <= age <= 64 and pneumonia == 1 and icu in (2, 97, 99) and intubed in (2, 97, 99):
        return {
            "rule_id": "MIDDLE_AGE_PNEUMONIA",
            "decision": "REQUEST_AI",
            "suggested_classification": 1,
            "message": "Middle-aged with pneumonia; request AI review with high-risk lean.",
        }

    # Rule 7: Home care, unknown pneumonia, no critical care -> request AI (lean low)
    if patient_type == 1 and pneumonia == 99 and icu in (2, 97, 99) and intubed in (2, 97, 99):
        return {
            "rule_id": "HOME_UNKNOWN_PNEUMONIA",
            "decision": "REQUEST_AI",
            "suggested_classification": 0,
            "message": "Home care with unknown pneumonia status; request AI with low-risk lean.",
        }

    # Default: fallback to AI (suggest low risk baseline)
    return {
        "rule_id": "FALLBACK_REQUEST_AI",
        "decision": "REQUEST_AI",
        "suggested_classification": 0,
        "message": "No specific rule matched; please request AI support.",
    }
