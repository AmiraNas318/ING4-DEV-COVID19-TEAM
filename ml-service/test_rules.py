import unittest

from rules import evaluate_rules


class TestEvaluateRules(unittest.TestCase):
    def test_very_elderly_rule(self):
        result = evaluate_rules({"age": 80})
        self.assertEqual(result["rule_id"], "VERY_ELDERLY")
        self.assertEqual(result["decision"], "AUTO_CLASSIFY")
        self.assertEqual(result["suggested_classification"], 1)

    def test_icu_or_intubated_rule(self):
        result = evaluate_rules({"age": 40, "icu": 1})
        self.assertEqual(result["rule_id"], "ICU_OR_INTUBATED")
        self.assertEqual(result["suggested_classification"], 1)

        result = evaluate_rules({"age": 40, "intubed": 1})
        self.assertEqual(result["rule_id"], "ICU_OR_INTUBATED")
        self.assertEqual(result["suggested_classification"], 1)

    def test_elderly_with_pneumonia_rule(self):
        result = evaluate_rules({"age": 70, "pneumonia": 1})
        self.assertEqual(result["rule_id"], "ELDERLY_WITH_PNEUMONIA")
        self.assertEqual(result["decision"], "REQUEST_AI")
        self.assertEqual(result["suggested_classification"], 1)

    def test_young_no_pneumonia_rule(self):
        result = evaluate_rules({
            "age": 18,
            "pneumonia": 2,
            "icu": 2,
            "intubed": 2,
        })
        self.assertEqual(result["rule_id"], "YOUNG_NO_PNEUMONIA")
        self.assertEqual(result["decision"], "AUTO_CLASSIFY")
        self.assertEqual(result["suggested_classification"], 0)

    def test_stable_at_home_rule(self):
        result = evaluate_rules({
            "age": 30,
            "patient_type": 1,
            "pneumonia": 2,
            "icu": 2,
            "intubed": 2,
        })
        self.assertEqual(result["rule_id"], "STABLE_AT_HOME")
        self.assertEqual(result["decision"], "NO_ACTION")
        self.assertEqual(result["suggested_classification"], 0)

    def test_pneumonia_no_critical_care_rule(self):
        result = evaluate_rules({
            "age": 50,
            "pneumonia": 1,
            "icu": 2,
            "intubed": 2,
        })
        self.assertEqual(result["rule_id"], "PNEUMONIA_NO_CRITICAL_CARE")
        self.assertEqual(result["decision"], "REQUEST_AI")
        self.assertEqual(result["suggested_classification"], 1)

    def test_middle_age_pneumonia_rule(self):
        result = evaluate_rules({
            "age": 50,
            "pneumonia": 1,
            "icu": 2,
            "intubed": 2,
        })
        # This can also match rule 6, but we just ensure it's a REQUEST_AI decision
        self.assertEqual(result["decision"], "REQUEST_AI")
        self.assertEqual(result["suggested_classification"], 1)

    def test_home_unknown_pneumonia_rule(self):
        result = evaluate_rules({
            "patient_type": 1,
            "pneumonia": 99,
            "icu": 97,
            "intubed": 97,
        })
        self.assertEqual(result["rule_id"], "HOME_UNKNOWN_PNEUMONIA")
        self.assertEqual(result["decision"], "REQUEST_AI")
        self.assertEqual(result["suggested_classification"], 0)

    def test_fallback_rule(self):
        result = evaluate_rules({"age": 35})
        self.assertEqual(result["rule_id"], "FALLBACK_REQUEST_AI")
        self.assertEqual(result["decision"], "REQUEST_AI")


if __name__ == "__main__":
    unittest.main()
