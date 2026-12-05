"""Write a shields.io endpoint JSON for the Plumb score, keeping Plumb's own message and colour.

Usage: python plumb-badge.py vendor/package output.json
"""

import json
import re
import sys
import urllib.request

LOGO = (
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">'
    '<line x1="10" y1="0.75" x2="10" y2="4.4" stroke="#fff" stroke-width="1.3" stroke-linecap="round"/>'
    '<circle cx="10" cy="5.9" r="1.4" fill="none" stroke="#fff" stroke-width="1.3"/>'
    '<polygon points="8.6,7.5 11.4,7.5 13.6,10.25 10,19.25 6.4,10.25" fill="#fff"/>'
    "</svg>"
)

package, output = sys.argv[1], sys.argv[2]
request = urllib.request.Request(
    f"https://plumbphp.dev/badges/{package}/composite.svg",
    headers={"User-Agent": "flatpickr-plumb-badge"},
)
svg = urllib.request.urlopen(request, timeout=30).read().decode()

message = re.search(r'aria-label="plumb: ([^"]+)"', svg)
# The value segment is the only <rect> offset with an x attribute.
color = re.search(r'<rect x="[\d.]+"[^>]*fill="(#[0-9a-fA-F]{3,8})"', svg)

if not message or not color:
    sys.exit("Could not read the score or colour from Plumb's badge.")

badge = {
    "schemaVersion": 1,
    "label": "plumb",
    "message": message.group(1),
    "color": color.group(1),
    "labelColor": "1e2340",
    "logoSvg": LOGO,
    "cacheSeconds": 300,
}

with open(output, "w") as file:
    json.dump(badge, file, indent=2)
    file.write("\n")

print(f"{badge['message']} ({badge['color']})")
