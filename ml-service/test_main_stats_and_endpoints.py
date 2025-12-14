import os
import tempfile
import unittest

import main


class TestComputeDataStats(unittest.TestCase):
    def setUp(self):
        # Reset cache between tests
        main._data_stats_cache = None

    def test_stats_uses_real_dataset(self):
        stats = main.compute_data_stats()
        self.assertIn("n_rows", stats)
        self.assertIn("n_columns", stats)
        self.assertIn("columns", stats)
        self.assertGreater(stats["n_rows"], 0)
        self.assertGreater(stats["n_columns"], 0)

    def test_stats_cache_is_reused(self):
        first = main.compute_data_stats()
        second = main.compute_data_stats()
        self.assertIs(first, second)

    def test_missing_dataset_raises(self):
        main._data_stats_cache = None
        with tempfile.TemporaryDirectory() as tmpdir:
            fake_path = os.path.join(tmpdir, "missing.csv")
            old_path = main.DATA_STATS_PATH
            try:
                main.DATA_STATS_PATH = fake_path
                with self.assertRaises(FileNotFoundError):
                    main.compute_data_stats()
            finally:
                main.DATA_STATS_PATH = old_path


class TestFlaskEndpoints(unittest.TestCase):
    def setUp(self):
        self.app = main.app.test_client()

    def test_health_endpoint(self):
        resp = self.app.get("/health")
        self.assertEqual(resp.status_code, 200)
        data = resp.get_json()
        self.assertIn("status", data)
        self.assertEqual(data["status"], "healthy")

    def test_symptoms_endpoint(self):
        resp = self.app.get("/symptoms")
        self.assertEqual(resp.status_code, 200)
        data = resp.get_json()
        self.assertIsInstance(data, dict)
        self.assertGreater(len(data.keys()), 0)

    def test_rules_evaluate_endpoint_requires_patient(self):
        resp = self.app.post("/rules/evaluate", json={})
        self.assertEqual(resp.status_code, 400)
        data = resp.get_json()
        self.assertIn("error", data)

    def test_rules_evaluate_endpoint_ok(self):
        payload = {"patient": {"age": 80}}
        resp = self.app.post("/rules/evaluate", json=payload)
        self.assertEqual(resp.status_code, 200)
        data = resp.get_json()
        self.assertIn("rule_id", data)

    def test_data_stats_endpoint(self):
        resp = self.app.get("/data-stats")
        self.assertEqual(resp.status_code, 200)
        data = resp.get_json()
        self.assertTrue(data["success"])
        self.assertIn("stats", data)


if __name__ == "__main__":
    unittest.main()
