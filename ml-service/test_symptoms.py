import unittest

from symptoms import get_symptom_catalog, SYMPTOM_CATALOG


class TestSymptomsCatalog(unittest.TestCase):
    def test_catalog_keys_match_constant(self):
        catalog = get_symptom_catalog()
        self.assertEqual(set(catalog.keys()), set(SYMPTOM_CATALOG.keys()))

    def test_values_are_copied(self):
        catalog = get_symptom_catalog()
        key = next(iter(catalog.keys()))
        original = SYMPTOM_CATALOG[key]
        copy_values = catalog[key]

        self.assertIsNot(original, copy_values)
        self.assertEqual(original, copy_values)

        copy_values.append("new-value")
        self.assertNotIn("new-value", SYMPTOM_CATALOG[key])


if __name__ == "__main__":
    unittest.main()
