<?php

$MESS['BELVEB_VACANCIES_GROUP_NAME'] = 'Editor_Career (HR)';
$MESS['BELVEB_VACANCIES_GROUP_DESCRIPTION'] = 'Публикация вакансий и разбор откликов. В админке видны только свои вакансии и отклики.';
$MESS['BELVEB_VACANCIES_MAIL_TYPE_NAME'] = 'Отклик на вакансию';
$MESS['BELVEB_VACANCIES_MAIL_TYPE_DESCRIPTION'] = "#EMAIL_TO# - Email для откликов
#VACANCY_ID# - ID вакансии
#VACANCY_NAME# - Должность
#VACANCY_URL# - Ссылка на вакансию
#APPLICANT_NAME# - ФИО соискателя
#APPLICANT_PHONE# - Телефон
#APPLICANT_EMAIL# - Email соискателя
#APPLICANT_POSITION# - Должность соискателя
#APPLICANT_DEPARTMENT# - Подразделение соискателя
#COMMENT# - Комментарий
#HAS_RESUME# - Резюме
#ADMIN_URL# - Ссылка на отклик в админке
#CREATED_AT# - Дата отклика";
$MESS['BELVEB_VACANCIES_MAIL_SUBJECT'] = 'Отклик на вакансию «#VACANCY_NAME#» — #APPLICANT_NAME#';
$MESS['BELVEB_VACANCIES_MAIL_BODY'] = '<table>
<tr><td>Вакансия</td><td>#VACANCY_NAME#</td></tr>
<tr><td>Соискатель</td><td>#APPLICANT_NAME#</td></tr>
<tr><td>Телефон</td><td>#APPLICANT_PHONE#</td></tr>
<tr><td>Email</td><td>#APPLICANT_EMAIL#</td></tr>
<tr><td>Должность</td><td>#APPLICANT_POSITION#</td></tr>
<tr><td>Подразделение</td><td>#APPLICANT_DEPARTMENT#</td></tr>
<tr><td>Комментарий</td><td>#COMMENT#</td></tr>
<tr><td>Резюме</td><td>#HAS_RESUME#</td></tr>
<tr><td>Дата</td><td>#CREATED_AT#</td></tr>
</table>
<p><a href="#VACANCY_URL#">Вакансия</a></p>
<p><a href="#ADMIN_URL#">Открыть отклик в админке</a></p>';
