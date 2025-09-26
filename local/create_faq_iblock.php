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

// Создаем тип инфоблока, если не существует
$iblockType = CIBlockType::GetList([], ['ID' => 'publications'])->Fetch();
if (!$iblockType) {
    $iblockTypeFields = [
        'ID' => 'publications',
        'SECTIONS' => 'Y',
        'IN_RSS' => 'N',
        'SORT' => 100,
        'LANG' => [
            'ru' => [
                'NAME' => 'Публикации',
                'SECTION_NAME' => 'Разделы',
                'ELEMENT_NAME' => 'Элементы'
            ],
            'en' => [
                'NAME' => 'Publications',
                'SECTION_NAME' => 'Sections',
                'ELEMENT_NAME' => 'Elements'
            ]
        ]
    ];
    
    $iblockType = new CIBlockType;
    $result = $iblockType->Add($iblockTypeFields);
    if ($result) {
        echo 'Тип инфоблока "publications" создан<br>';
    } else {
        echo 'Ошибка создания типа инфоблока: ' . $iblockType->LAST_ERROR . '<br>';
    }
} else {
    echo 'Тип инфоблока "publications" уже существует<br>';
}

// Создаем инфоблок
$iblock = new CIBlock;
$iblockFields = [
    'NAME' => 'Вопрос-ответ',
    'CODE' => 'faq',
    'IBLOCK_TYPE_ID' => 'publications',
    'LIST_PAGE_URL' => '',
    'DETAIL_PAGE_URL' => '',
    'INDEX_ELEMENT' => 'N',
    'INDEX_SECTION' => 'N',
    'VERSION' => 1,
    'SITE_ID' => ['s1'],
    'ACTIVE' => 'Y',
    'GROUP_ID' => [
        2 => 'R' // Все посетители - чтение
    ]
];

$iblockId = $iblock->Add($iblockFields);
if ($iblockId) {
    echo 'Инфоблок "Вопрос-ответ" создан, ID: ' . $iblockId . '<br>';
    
    // Создаем свойство Email
    $propertyEmail = new CIBlockProperty;
    $propertyEmailFields = [
        'NAME' => 'Email',
        'CODE' => 'EMAIL',
        'IBLOCK_ID' => $iblockId,
        'PROPERTY_TYPE' => 'S',
        'USER_TYPE' => 'Email',
        'IS_REQUIRED' => 'Y',
        'SORT' => 100,
        'ACTIVE' => 'Y'
    ];
    $propertyEmailId = $propertyEmail->Add($propertyEmailFields);
    if ($propertyEmailId) {
        echo 'Свойство "Email" создано, ID: ' . $propertyEmailId . '<br>';
    } else {
        echo 'Ошибка создания свойства Email: ' . $propertyEmail->LAST_ERROR . '<br>';
    }
    
    // Создаем свойство Детальное описание
    $propertyDetail = new CIBlockProperty;
    $propertyDetailFields = [
        'NAME' => 'Детальное описание',
        'CODE' => 'DETAIL_ANSWER',
        'IBLOCK_ID' => $iblockId,
        'PROPERTY_TYPE' => 'S',
        'USER_TYPE' => 'HTML',
        'SORT' => 200,
        'ACTIVE' => 'Y'
    ];
    $propertyDetailId = $propertyDetail->Add($propertyDetailFields);
    if ($propertyDetailId) {
        echo 'Свойство "Детальное описание" создано, ID: ' . $propertyDetailId . '<br>';
    } else {
        echo 'Ошибка создания свойства Детальное описание: ' . $propertyDetail->LAST_ERROR . '<br>';
    }
    
} else {
    echo 'Ошибка создания инфоблока: ' . $iblock->LAST_ERROR . '<br>';
}

echo '<br><a href="/bitrix/admin/iblock_list_admin.php?type=publications">Перейти к списку инфоблоков</a>';

require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/epilog_after.php');