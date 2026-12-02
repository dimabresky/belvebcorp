"""Admin/ajax checks from ACCESS_MATRIX.json brief (ids user-395 … admin-499, …)."""

from __future__ import annotations


def admin_checks() -> list[dict]:
    """Return non-public matrix checks."""

    def c(
        role: str,
        kind: str,
        url: str,
        expect: str,
        cid: str,
        source: str,
        **extra: str,
    ) -> dict:
        row = {
            "role": role,
            "kind": kind,
            "url": url,
            "expect": expect,
            "source": source,
            "id": cid,
        }
        row.update(extra)

        return row

    ib = "/bitrix/admin/iblock_element_admin.php?IBLOCK_ID={iblock:%s}&type={type:%s}&lang=ru"
    fm = "/bitrix/admin/fileman_html_edit.php?lang=ru&site=s1&path=%s"

    checks: list[dict] = []

    # USER admin denies (395–405)
    user_admin_denies = [
        ("/bitrix/admin/", "user-395", "Матрица 4: доступ в админку ❌"),
        ("/bitrix/admin/belveb_notify_list.php?lang=ru", "user-396", "Матрица 4"),
        ("/bitrix/admin/belveb_awards_list.php?lang=ru", "user-397", "Матрица 4"),
        ("/bitrix/admin/belveb_vacancies_list.php?lang=ru", "user-398", "Матрица 4"),
        ("/bitrix/admin/belveb_vacancies_applications.php?lang=ru", "user-399", "Матрица 4"),
        ("/bitrix/admin/belveb_vacancies_settings.php?lang=ru", "user-400", "Матрица 4"),
        ("/bitrix/admin/belveb_absence_list.php?lang=ru", "user-401", "Матрица 4"),
        ("/bitrix/admin/belveb_auth_settings.php?lang=ru", "user-402", "Матрица 4"),
        ("/bitrix/admin/user_admin.php?lang=ru", "user-403", "Матрица 4"),
        ("/bitrix/admin/settings.php?lang=ru", "user-404", "Матрица 4"),
        (ib % ("news", "news"), "user-405", "Матрица 1"),
    ]
    for url, cid, source in user_admin_denies:
        checks.append(c("USER", "admin", url, "deny", cid, source))

    cm = "CONTENT_MANAGER"
    for key, cid, source in [
        ("news", "content_manager-406", "Роль 3 / Матрица 1 ✏️"),
        ("leisure", "content_manager-407", "Роль 3 / Матрица 1 ✏️"),
        ("home_hero", "content_manager-408", "Роль 3 / Матрица 1 ✏️"),
        ("media", "content_manager-409", "Роль 3 / Матрица 1 ✏️"),
    ]:
        checks.append(c(cm, "admin", ib % (key, key), "allow", cid, source))
    for url, cid in [
        (ib % ("vacancies", "vacancies"), "content_manager-410"),
        (ib % ("award_categories", "award_categories"), "content_manager-411"),
        (ib % ("shop_products", "shop_products"), "content_manager-412"),
        (ib % ("departments", "departments"), "content_manager-413"),
        (ib % ("booking_rooms", "booking_rooms"), "content_manager-414"),
    ]:
        checks.append(c(cm, "admin", url, "deny", cid, "Только свои разделы"))
    for url, cid in [
        ("/bitrix/admin/belveb_notify_list.php?lang=ru", "content_manager-415"),
        ("/bitrix/admin/belveb_awards_list.php?lang=ru", "content_manager-416"),
        ("/bitrix/admin/belveb_vacancies_list.php?lang=ru", "content_manager-417"),
        ("/bitrix/admin/belveb_auth_settings.php?lang=ru", "content_manager-418"),
        ("/bitrix/admin/user_admin.php?lang=ru", "content_manager-419"),
    ]:
        checks.append(c(cm, "admin", url, "deny", cid, "Роль 3"))

    ec = "EDITOR_CAREER"
    checks.extend([
        c(ec, "admin", "/bitrix/admin/belveb_vacancies_list.php?lang=ru", "allow", "editor_career-420", "Роль 4"),
        c(ec, "admin", "/bitrix/admin/belveb_vacancies_applications.php?lang=ru", "allow", "editor_career-421", "Роль 4"),
        c(ec, "admin", ib % ("vacancies", "vacancies"), "allow", "editor_career-422", "Роль 4"),
        c(ec, "admin", "/bitrix/admin/belveb_vacancies_settings.php?lang=ru", "deny", "editor_career-423",
          "Код: Vacancies\\Access::canEditSettings — только админ"),
        c(ec, "admin", ib % ("news", "news"), "deny", "editor_career-424", "Матрица 2"),
        c(ec, "admin", ib % ("award_categories", "award_categories"), "deny", "editor_career-425", "Матрица 2"),
        c(ec, "admin", "/bitrix/admin/belveb_awards_list.php?lang=ru", "deny", "editor_career-426", "Матрица 2"),
    ])

    ea = "EDITOR_AWARDS"
    checks.extend([
        c(ea, "admin", "/bitrix/admin/belveb_awards_list.php?lang=ru", "allow", "editor_awards-427", "Роль 5"),
        c(ea, "admin", ib % ("award_categories", "award_categories"), "allow", "editor_awards-428", "Роль 5"),
        c(ea, "admin", "/bitrix/admin/belveb_vacancies_list.php?lang=ru", "deny", "editor_awards-429", "Матрица 2"),
        c(ea, "admin", "/bitrix/admin/belveb_notify_list.php?lang=ru", "deny", "editor_awards-430", "Матрица 2"),
        c(ea, "admin", ib % ("news", "news"), "deny", "editor_awards-431", "Матрица 2"),
    ])

    editor_pages = [
        ("EDITOR_EVEREST", "editor_everest", 432, "/resources/everest/index.php", "allow"),
        ("EDITOR_EVEREST", "editor_everest", 433, "/resources/blagopoluchie/index.php", "deny"),
        ("EDITOR_EVEREST", "editor_everest", 434, "/resources/belvebvolna/index.php", "deny"),
        ("EDITOR_EVEREST", "editor_everest", 435, "/resources/edi/index.php", "deny"),
        ("EDITOR_EVEREST", "editor_everest", 436, "/resources/blagotvoritelnost/index.php", "deny"),
        ("EDITOR_WELLBEING", "editor_wellbeing", 438, "/resources/blagopoluchie/index.php", "allow"),
        ("EDITOR_TEAMBUILDING", "editor_teambuilding", 444, "/resources/belvebvolna/index.php", "allow"),
        ("EDITOR_EDI", "editor_edi", 450, "/resources/edi/index.php", "allow"),
        ("EDITOR_CHARITY", "editor_charity", 456, "/resources/blagotvoritelnost/index.php", "allow"),
    ]
    for role, prefix, num, path, expect in editor_pages:
        source = "Матрица 2 ✏️ — форма редактора открывается (без сохранения)" if expect == "allow" else "Матрица 2 👁 чужая страница"
        checks.append(
            c(role, "admin", fm % path, expect, f"{prefix}-{num}", source)
        )

    checks.extend([
        c("EDITOR_EVEREST", "admin", ib % ("news", "news"), "deny", "editor_everest-437", "Матрица 2"),
        c("EDITOR_WELLBEING", "admin", fm % "/resources/everest/index.php", "deny", "editor_wellbeing-439", "Матрица 2 👁 чужая страница"),
        c("EDITOR_EDI", "admin", ib % ("edi", "edi"), "allow", "editor_edi-462", "Роль 9"),
        c("EDITOR_CHARITY", "admin", ib % ("charity", "charity"), "allow", "editor_charity-463", "Роль 10"),
        c("SHOP_MANAGER", "admin", ib % ("shop_products", "shop_products"), "allow", "shop_manager-466", "Матрица 4 ✏️ витрина"),
        c("SHOP_MANAGER", "admin", ib % ("news", "news"), "deny", "shop_manager-467", "Матрица 4 «только магазин»"),
        c("DEPT_MANAGER", "admin", "/bitrix/admin/", "allow", "dept_manager-473", "Матрица 4 ✅ (только свой отдел)"),
        c("DEPT_MANAGER", "admin", "/bitrix/admin/user_edit.php?lang=ru&ID={user:DEPT_COLLEAGUE}", "allow", "dept_manager-474",
          "Матрица 4 ✏️🏢: коллега своего отдела",
          note="коллега с UF_DEPARTMENT в зоне dept_manager_<ID> (как вкладка «Работники» карточки отдела)"),
        c("DEPT_MANAGER", "admin", ib % ("departments", "departments"), "allow_readonly", "dept_manager-478",
          "Матрица 4: инфоблок подразделений",
          note="read-only: список/форма без сохранения"),
        c("DEPT_MANAGER", "admin", ib % ("job_instructions", "job_instructions"), "allow_readonly", "dept_manager-479",
          "Матрица 4: должностные инструкции",
          note="read-only: список/форма без сохранения"),
        c("DEPT_MANAGER", "admin", "/bitrix/admin/belveb_absence_list.php?lang=ru", "allow_readonly", "dept_manager-480",
          "Матрица 4: отсутствия",
          note="read-only: без создания/сохранения записей"),
        c("DEPT_MANAGER", "admin", "/bitrix/admin/user_edit.php?lang=ru", "deny", "dept_manager-475",
          "Матрица 4: нельзя создавать пользователей"),
        c("DEPT_MANAGER", "admin", "/bitrix/admin/user_edit.php?lang=ru&ID={user:USER}", "deny", "dept_manager-476",
          "Матрица 4: чужое подразделение (учётка USER)"),
        c("DEPT_MANAGER", "admin", "/bitrix/admin/user_edit.php?lang=ru&ID={user:DEPT_ALIEN}", "deny", "dept_manager-477",
          "Матрица 4: нельзя править сотрудника другого отдела",
          note="e2e резолвит DEPT_ALIEN под ADMIN: группа dept_<ID> без пересечения с отделом ответственного"),
        c("TECH_SUPPORT", "admin", "/bitrix/admin/user_admin.php?lang=ru", "allow", "tech_support-480", "Матрица 4 👁 все сотрудники"),
        c("TECH_SUPPORT", "admin", "/bitrix/admin/user_edit.php?lang=ru&ID={user:USER}", "allow_readonly", "tech_support-481",
          "Матрица 4: просмотр без редактирования", note="main=R: форма открывается без «Сохранить/Применить»"),
        c(
            "TECH_SUPPORT",
            "admin",
            "/bitrix/admin/belveb_auth_settings.php?lang=ru",
            "deny",
            "tech_support-482",
            "Матрица 4: настройка интеграций",
            note="страницы настроек СУС пока нет (TZ-2 отложено); belveb_auth_settings — только админ",
        ),
        c("TECH_SUPPORT", "admin", "/bitrix/admin/fileman_admin.php?lang=ru&site=s1&path=%2Fupload%2Fup%2Flogs", "allow",
          "tech_support-483", "Роль 2: логи интеграций (права на папку + fileman)"),
        c("TECH_SUPPORT", "admin", "/bitrix/admin/event_log.php?lang=ru", "allow", "tech_support-484", "Роль 2: журнал событий"),
    ])

    admin_pages = [
        ("belveb_notify_list.php", "admin-487"),
        ("belveb_awards_list.php", "admin-488"),
        ("belveb_vacancies_list.php", "admin-489"),
        ("belveb_vacancies_applications.php", "admin-490"),
        ("belveb_vacancies_settings.php", "admin-491"),
        ("belveb_absence_list.php", "admin-492"),
        ("belveb_auth_settings.php", "admin-493"),
        ("user_admin.php", "admin-494"),
        ("settings.php", "admin-495"),
    ]
    for page, cid in admin_pages:
        checks.append(c("ADMIN", "admin", f"/bitrix/admin/{page}?lang=ru", "allow", cid, "Admin ✅"))
    for key, cid in [
        ("news", "admin-496"),
        ("vacancies", "admin-497"),
        ("shop_products", "admin-498"),
        ("booking_rooms", "admin-499"),
    ]:
        checks.append(c("ADMIN", "admin", ib % (key, key), "allow", cid, "Admin ✅"))

    return checks