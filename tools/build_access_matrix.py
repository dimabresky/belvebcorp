#!/usr/bin/env python3
"""Build config/access_matrix.json from embedded structure (source: product brief 2026-11-29)."""

from __future__ import annotations

import json
import sys
from pathlib import Path

_TOOLS = Path(__file__).resolve().parent
if str(_TOOLS) not in sys.path:
    sys.path.insert(0, str(_TOOLS))

REPO = Path(__file__).resolve().parents[1]
OUT = REPO / "config" / "access_matrix.json"

AUTH_PUBLIC_PATHS = [
    "/",
    "/about/",
    "/about/board/",
    "/news/",
    "/leisure/",
    "/discount/",
    "/departments/",
    "/shop/",
    "/resources/",
    "/resources/everest/",
    "/resources/blagopoluchie/",
    "/resources/belvebvolna/",
    "/resources/edi/",
    "/resources/blagotvoritelnost/",
    "/canteen/",
    "/employers/media/",
    "/employers/",
    "/employers/birthdays/",
    "/employers/awards/",
    "/employers/career/",
    "/employers/absent/",
    "/employers/new/",
    "/profile/",
    "/profile/notifications/",
    "/profile/bookings/",
    "/profile/awards/",
    "/booking/",
    "/surveys/",
]

# Guest may read only /, /about/ (except chronicle and obedineniya) and /leisure/.
# expect is per URL so closing a section does not renumber later check ids.
GUEST_PUBLIC = [
    ("/", "guest-001", "allow"),
    ("/about/", "guest-002", "allow"),
    ("/about/board/", "guest-003", "allow"),
    ("/news/", "guest-004", "deny"),
    ("/leisure/", "guest-005", "allow"),
    ("/discount/", "guest-006", "deny"),
    ("/departments/", "guest-007", "deny"),
    ("/shop/", "guest-008", "deny"),
    ("/resources/", "guest-009", "deny"),
    ("/resources/everest/", "guest-010", "deny"),
    ("/resources/blagopoluchie/", "guest-011", "deny"),
    ("/resources/belvebvolna/", "guest-012", "deny"),
    ("/resources/edi/", "guest-013", "deny"),
    ("/resources/blagotvoritelnost/", "guest-014", "deny"),
    ("/canteen/", "guest-015", "deny"),
    ("/about/supervisors/", "guest-031", "allow"),
    ("/about/strategy-mission/", "guest-032", "allow"),
    ("/about/holding/", "guest-033", "allow"),
    ("/about/chronicle/", "guest-034", "deny"),
    ("/about/obedineniya/", "guest-035", "deny"),
]

GUEST_OPEN_SOURCE = "Гость: открыты /, /about/ (кроме chronicle и obedineniya), /leisure/"
GUEST_CLOSED_SOURCE = "Гость: раздел закрыт (G2=D, авторизованным R)"

GUEST_DENY = [
    ("/employers/", "guest-017"),
    ("/employers/birthdays/", "guest-018"),
    ("/employers/awards/", "guest-019"),
    ("/employers/career/", "guest-020"),
    ("/employers/absent/", "guest-021"),
    ("/employers/new/", "guest-022"),
    ("/profile/", "guest-023"),
    ("/profile/notifications/", "guest-024"),
    ("/profile/bookings/", "guest-025"),
    ("/profile/awards/", "guest-026"),
    ("/booking/", "guest-027"),
    ("/surveys/", "guest-028"),
]

AUTH_ROLES_PREFIX = {
    "ADMIN": "admin",
    "TECH_SUPPORT": "tech_support",
    "CONTENT_MANAGER": "content_manager",
    "EDITOR_CAREER": "editor_career",
    "EDITOR_AWARDS": "editor_awards",
    "EDITOR_EVEREST": "editor_everest",
    "EDITOR_WELLBEING": "editor_wellbeing",
    "EDITOR_TEAMBUILDING": "editor_teambuilding",
    "EDITOR_EDI": "editor_edi",
    "EDITOR_CHARITY": "editor_charity",
    "DEPT_MANAGER": "dept_manager",
    "SHOP_MANAGER": "shop_manager",
    "USER": "user",
}

# Hand-crafted tail checks (admin/ajax) from ACCESS_MATRIX.json brief
TAIL_CHECKS: list[dict] = [
    {"role": "GUEST", "kind": "admin", "url": "/bitrix/admin/", "expect": "deny", "source": "Матрица 4", "id": "guest-029"},
    {"role": "GUEST", "kind": "ajax", "url": "/local/ajax/resources_search.php", "expect": "deny", "source": "AGENTS.md: гость → 403 JSON", "id": "guest-030"},
]


def load_static() -> dict:
    static_path = Path(__file__).with_name("access_matrix.static.json")
    if static_path.is_file():
        with static_path.open(encoding="utf-8") as fh:
            return json.load(fh)
    raise SystemExit(f"Missing {static_path}")


def build_checks() -> list[dict]:
    checks: list[dict] = []

    for url, cid, expect in GUEST_PUBLIC:
        entry = {
            "role": "GUEST",
            "kind": "public",
            "url": url,
            "expect": expect,
            "source": GUEST_OPEN_SOURCE if expect == "allow" else GUEST_CLOSED_SOURCE,
            "id": cid,
        }
        checks.append(entry)

    checks.append(
        {
            "role": "GUEST",
            "kind": "public",
            "url": "/employers/media/",
            "expect": "deny",
            "source": "Роли п.14 «Не видит»; матрицы 1,3,5",
            "note": "гостю закрыт весь /employers/ (решение 2026-11-29)",
            "id": "guest-016",
        }
    )

    for url, cid in GUEST_DENY:
        checks.append(
            {
                "role": "GUEST",
                "kind": "public",
                "url": url,
                "expect": "deny",
                "source": "Роли п.14 «Не видит»; матрицы 1,3,5",
                "id": cid,
            }
        )

    checks.extend(TAIL_CHECKS)

    role_start_ids = {
        "ADMIN": 31,
        "TECH_SUPPORT": 59,
        "CONTENT_MANAGER": 87,
        "EDITOR_CAREER": 115,
        "EDITOR_AWARDS": 143,
        "EDITOR_EVEREST": 171,
        "EDITOR_WELLBEING": 199,
        "EDITOR_TEAMBUILDING": 227,
        "EDITOR_EDI": 255,
        "EDITOR_CHARITY": 283,
        "DEPT_MANAGER": 311,
        "SHOP_MANAGER": 339,
        "USER": 367,
    }

    for role, start in role_start_ids.items():
        prefix = AUTH_ROLES_PREFIX[role]
        for idx, path in enumerate(AUTH_PUBLIC_PATHS):
            checks.append(
                {
                    "role": role,
                    "kind": "public",
                    "url": path,
                    "expect": "allow",
                    "source": "Матрицы 1–3, 5: авторизованный видит всё публичное",
                    "id": f"{prefix}-{start + idx:03d}",
                }
            )

    try:
        from access_matrix_checks_extra import admin_checks

        checks.extend(admin_checks())
    except ImportError:
        extra_path = Path(__file__).with_name("access_matrix.checks_extra.json")
        if extra_path.is_file():
            with extra_path.open(encoding="utf-8") as fh:
                checks.extend(json.load(fh))

    return checks


def main() -> None:
    data = load_static()
    data["checks"] = build_checks()
    OUT.parent.mkdir(parents=True, exist_ok=True)
    with OUT.open("w", encoding="utf-8") as fh:
        json.dump(data, fh, ensure_ascii=False, indent=1)
        fh.write("\n")
    print(f"Wrote {OUT} ({len(data['checks'])} checks)")


if __name__ == "__main__":
    main()