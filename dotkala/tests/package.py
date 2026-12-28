"""Build a portable WordPress theme archive (forward slash entry paths)."""
from pathlib import Path
import sys
from zipfile import ZipFile, ZIP_DEFLATED

theme = Path(__file__).resolve().parent.parent
destination = Path(sys.argv[1]).resolve()
if destination == theme or theme in destination.parents:
    raise SystemExit('Write the archive outside the theme directory.')
destination.parent.mkdir(parents=True, exist_ok=True)
with ZipFile(destination, 'w', ZIP_DEFLATED) as archive:
    for source in sorted(theme.rglob('*')):
        relative = source.relative_to(theme)
        if relative.parts[0] in {'tools', 'tests'}:
            continue
        # Private reference material and authenticated-site captures are not
        # marketplace deliverables. Keep them only in the working tree.
        if relative.parts[0] == 'doc' and source.name not in {'RELEASE-1.3.0.md', 'INSTALL.md', 'LICENSES.md', 'CHANGELOG.md'}:
            continue
        if source.is_file() and not source.is_symlink() and not any(part in {'.git', '__pycache__', 'node_modules'} for part in source.relative_to(theme).parts):
            archive.write(source, source.relative_to(theme.parent).as_posix())
with ZipFile(destination) as archive:
    names = archive.namelist()
    assert not any('\\' in name for name in names)
    assert not any(name.startswith((f'{theme.name}/tools/', f'{theme.name}/tests/')) for name in names)
    for required in ('style.css', 'functions.php', 'doc/RELEASE-1.3.0.md', 'assets/demo/starter-layouts.json'):
        assert f'{theme.name}/{required}' in names
    assert archive.testzip() is None
print(f'PASS: {len(names)} portable entries; archive integrity verified: {destination}')
