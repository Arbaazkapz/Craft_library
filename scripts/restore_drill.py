"""Local-only, simulated S3 recovery. Accepts synthetic test output only."""
import hashlib
from pathlib import Path
import sys
import boto3
from moto import mock_aws


@mock_aws
def drill(folder):
    s3 = boto3.client("s3", region_name="us-east-1")
    source, backup, target = "test-origin", "test-backup", "test-restore"
    for name in (source, backup, target):
        s3.create_bucket(Bucket=name)
        s3.put_bucket_versioning(Bucket=name, VersioningConfiguration={"Status": "Enabled"})
    manifest = {}
    for name in ("crochet", "stems", "beads"):
        key = "guides/" + name + ".pdf"
        data = (folder / (name + ".pdf")).read_bytes()
        assert data.startswith(b"%PDF")
        s3.put_object(Bucket=source, Key=key, Body=data)
        copy = s3.copy_object(Bucket=backup, Key=key, CopySource={"Bucket": source, "Key": key})
        manifest[key] = copy["VersionId"], hashlib.sha256(data).digest()
        s3.delete_object(Bucket=source, Key=key)
    assert not s3.list_objects_v2(Bucket=source)["KeyCount"]
    for key, (version, digest) in manifest.items():
        s3.copy_object(Bucket=target, Key=key, CopySource={"Bucket": backup, "Key": key, "VersionId": version})
        assert hashlib.sha256(s3.get_object(Bucket=target, Key=key)["Body"].read()).digest() == digest
    print("Simulated S3 version restore verified", len(manifest), "PDFs")


if __name__ == "__main__":
    drill(Path(sys.argv[1]))
