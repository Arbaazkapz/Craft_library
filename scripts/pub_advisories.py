"""Inspect published ranges for every hosted lockfile entry. Requires PyYAML and curl."""
import concurrent.futures
import json
import subprocess
import sys
from pathlib import Path
import yaml

def query(pair):
    name, version = pair
    try:
        data = json.loads(subprocess.check_output([
            "curl", "--fail", "--silent", "--max-time", "18", "--retry", "1",
            f"https://pub.dev/api/packages/{name}/advisories"]))
        for entry in data["advisories"]:
            if entry.get("withdrawn"):
                continue
            for item in entry["affected"]:
                if item["package"]["name"] == name:
                    print(name,version,entry["id"],item.get("ranges"),"explicit match",version in item.get("versions",[]),flush=True)
        return True
    except (ValueError, KeyError, subprocess.CalledProcessError):
        print("unavailable", name, flush=True)
        return False

lock = yaml.safe_load((Path(__file__).resolve().parents[1]/'mobile/pubspec.lock').read_text())
packages = [(k,v["version"]) for k,v in lock["packages"].items() if v["source"]=="hosted"]
with concurrent.futures.ThreadPoolExecutor(8) as pool:
    passed = sum(pool.map(query,packages))
print(f"{passed}/{len(packages)} feeds read. Review all printed ranges manually.")
sys.exit(passed != len(packages))
