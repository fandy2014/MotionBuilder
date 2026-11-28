import json
import os
from pathlib import Path
import subprocess
import tempfile
import unittest

ROOT = Path(__file__).resolve().parents[1]


class StudioWorkerTest(unittest.TestCase):
    def call(self, action, data, args):
        completed = subprocess.run(
            ["node", "server/studio-worker.mjs", action],
            cwd=ROOT, text=True, input=json.dumps(args), capture_output=True,
            env={**os.environ, "VG_DATA": str(data), "AI_MOCK": "1"}, timeout=30,
        )
        self.assertEqual(completed.returncode, 0, completed.stderr)
        events = [json.loads(line) for line in completed.stdout.splitlines()]
        self.assertEqual(events[-1]["type"], "result")
        return events[-1]["data"]

    def test_review_edit_and_revision(self):
        with tempfile.TemporaryDirectory() as directory:
            data = Path(directory)
            catalog = self.call("catalog", data, {})
            self.assertTrue(catalog["voices"] and catalog["music"] and catalog["sfx"]["ambient"])
            job = {
                "id": "review-test", "kind": "auto", "prompt": "Siklus air", "name": "Air", "log": [],
                "options": {"engine": "remotion", "provider": "claude", "review": True,
                            "voice": catalog["voices"][0]["id"], "images": [], "length": "pendek"},
            }
            result = self.call("render", data, {"job": job})
            self.assertEqual(result["status"], "review")
            self.assertEqual(len(result["plan"]["scenes"]), 2)
            edit = self.call("edit", data, {"from": job["id"], "images": 0, "note": "Ubah warna air",
                                            "plan": {**result["plan"], "title": "Judul revisi"}})
            self.assertEqual(edit["full"]["title"], "Judul revisi")
            self.assertTrue(all(s["redo"] for s in edit["full"]["scenes"]))
            self.assertEqual(len(edit["plan"]["scenes"]), 2)
            original = json.loads((data / "auto" / job["id"] / "plan.json").read_text())
            self.assertEqual(original["title"], result["plan"]["title"])


if __name__ == "__main__":
    unittest.main()
