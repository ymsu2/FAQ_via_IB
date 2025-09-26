<?php
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');

// Проверяем авторизацию в админке
global $USER;
if (!$USER->IsAdmin()) {
    die('Доступ запрещен. Требуются права администратора.');
}

if (!CModule::IncludeModule('iblock')) {
    die('Модуль iblock не установлен');
}

// Создаем тестовый элемент
$el = new CIBlockElement;

$PROP = array();
$PROP['EMAIL'] = 'test@example.com'; // Замените на реальный email

$arLoadProductArray = Array(
    "MODIFIED_BY"    => $USER->GetID(),
    "IBLOCK_SECTION_ID" => false,
    "IBLOCK_ID"      => 13, // ID вашего инфоблока
    "PROPERTY_VALUES"=> $PROP,
    "NAME"           => "Тестовый вопрос с сайта",
    "CODE"           => "test_question_" . time(), // Добавляем символьный код
    "ACTIVE"         => "Y",
    "PREVIEW_TEXT"   => "Это тестовый вопрос созданный через API",
    "DETAIL_TEXT"    => "", // Пока пусто - ответа нет
);

// Создаем вопрос
$PRODUCT_ID = $el->Add($arLoadProductArray);

if ($PRODUCT_ID) {
    echo "Вопрос создан, ID: $PRODUCT_ID<br>";
    
    // Ждем 2 секунды и добавляем ответ
    sleep(2);
    
    // Обновляем элемент, добавляя ответ
    $arLoadProductArray = Array(
        "DETAIL_TEXT" => "Это тестовый ответ на ваш вопрос",
    );
    
    $res = $el->Update($PRODUCT_ID, $arLoadProductArray);
    
    if ($res) {
        echo "Ответ добавлен, письмо должно быть отправлено на email: test@example.com<br>";
        echo "Проверьте почту и папку 'Спам'<br>";
    } else {
        echo "Ошибка добавления ответа: " . $el->LAST_ERROR . "<br>";
    }
} else {
    echo "Ошибка создания вопроса: " . $el->LAST_ERROR . "<br>";
}

echo '<br><a href="/bitrix/admin/iblock_element_edit.php?IBLOCK_ID=13&type=publications&ID='.$PRODUCT_ID.'">Редактировать элемент</a>';

require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/epilog_after.php');