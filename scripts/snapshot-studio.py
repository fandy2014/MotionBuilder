"""Buat snapshot privat yang dapat dibaca oleh studio:import."""
import argparse
import hashlib
import os
from pathlib import Path
import tarfile
import tempfile


def sources(data, download):
    files = {}
    for directory, children, names in os.walk(data):
        folder = Path(directory)
        children[:] = [
            name for name in children
            if name != "node_modules" and not (folder / name).is_symlink()
            and (folder / name) != data / "uploads/tmp"
        ]
        for name in names:
            path = folder / name
            if path.is_file() and not path.is_symlink():
                files["data/" + path.relative_to(data).as_posix()] = path
    if download:
        key = "data/legacy/terowongan-tbm.mp4"
        if key in files and not files[key].samefile(download):
            raise ValueError("Dua sumber ditemukan untuk unduhan lama TBM.")
        files[key] = download
    return files


def digest(stream):
    return hashlib.file_digest(stream, "sha256").digest()


def signature(path):
    status = path.stat()
    return status.st_dev, status.st_ino, status.st_size, status.st_mtime_ns, status.st_ctime_ns


def create(data, output, download):
    if not (data / "config.json").is_file() or not (data / "out").is_dir():
        raise ValueError("Direktori data lama harus berisi config.json dan out.")
    if output.is_relative_to(data):
        raise ValueError("Simpan snapshot di luar direktori data.")
    if output.exists():
        raise FileExistsError(output)
    output.parent.mkdir(mode=0o700, parents=True, exist_ok=True)
    with tempfile.NamedTemporaryFile(dir=output.parent, prefix=".snapshot-") as staging:
        entries = sources(data, download)
        before = {key: signature(path) for key, path in entries.items()}
        with tarfile.open(fileobj=staging, mode="w:gz", compresslevel=1) as archive:
            archive.add(data / "out", arcname="data/out", recursive=False)
            for key, source in sorted(entries.items()):
                archive.add(source, arcname=key, recursive=False)
        staging.flush()
        os.fsync(staging.fileno())
        staging.seek(0)
        with tarfile.open(fileobj=staging, mode="r|gz") as archive:
            checked = set()
            for member in archive:
                if member.isdir():
                    continue
                if not member.isfile() or member.name not in entries or member.name in checked:
                    raise ValueError("Isi snapshot berbeda dari sumber.")
                with entries[member.name].open("rb") as source:
                    if digest(archive.extractfile(member)) != digest(source):
                        raise ValueError("Sumber berubah ketika disalin: " + member.name)
                checked.add(member.name)
        after = {key: signature(path) for key, path in sources(data, download).items()}
        if checked != set(after) or before != after:
            raise ValueError("Daftar berkas berubah ketika snapshot dibuat.")
        os.link(staging.name, output)
        print(f"Snapshot privat selesai. {len(checked)} berkas terverifikasi.")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("data", type=Path)
    parser.add_argument("output", type=Path)
    parser.add_argument("--legacy-download", type=Path)
    args = parser.parse_args()
    create(args.data.resolve(), args.output.resolve(), args.legacy_download.resolve(strict=True) if args.legacy_download else None)
