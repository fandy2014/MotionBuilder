import pathlib, unittest

class ProductionBoundary(unittest.TestCase):
    def test_render_dispatch_requires_sandbox(self):
        root = pathlib.Path(__file__).resolve().parents[1]
        code = (root/'laravel/app/Jobs/RenderVideo.php').read_text()
        self.assertIn('IsolatedRender::run', code)
        self.assertNotIn("$engine->run('render'", code)
