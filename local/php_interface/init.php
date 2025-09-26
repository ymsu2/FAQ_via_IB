<?php
use Bitrix\Main\EventManager;
use Bitrix\Main\Mail\Event;
use Bitrix\Main\Loader;
use Bitrix\Main\Config\Option;

defined('B_PROLOG_INCLUDED') || die();

// Функция для создания почтового события и шаблона
if (!function_exists('createFaqMailEvent')) {
    function createFaqMailEvent() {
        if (!CModule::IncludeModule('main')) {
            return false;
        }

        // Проверяем, существует ли тип почтового события
        $eventType = CEventType::GetList([], ['EVENT_NAME' => 'FAQ_ANSWER'])->Fetch();
        if (!$eventType) {
            $et = new CEventType;
            $result = $et->Add([
                'LID' => 'ru',
                'EVENT_NAME' => 'FAQ_ANSWER',
                'NAME' => 'Отправка ответа на вопрос',
                'DESCRIPTION' => '#EMAIL# - Email получателя\n#QUESTION# - Текст вопроса\n#ANSWER# - Текст ответа'
            ]);
            
            if ($result) {
                AddMessage2Log('Тип почтового события FAQ_ANSWER создан');
            } else {
                global $APPLICATION;
                $error = $APPLICATION->GetException();
                AddMessage2Log('Ошибка создания типа почтового события: ' . ($error ? $error->GetString() : 'неизвестная ошибка'));
            }
        }

        // Проверяем, существует ли почтовый шаблон
        $eventMessage = CEventMessage::GetList([], ['EVENT_NAME' => 'FAQ_ANSWER'])->Fetch();
        if (!$eventMessage) {
            $em = new CEventMessage;
            $result = $em->Add([
                'ACTIVE' => 'Y',
                'EVENT_NAME' => 'FAQ_ANSWER',
                'LID' => ['s1'],
                'EMAIL_FROM' => '#DEFAULT_EMAIL_FROM#',
                'EMAIL_TO' => '#EMAIL#',
                'SUBJECT' => 'Ответ на ваш вопрос!',
                'BODY_TYPE' => 'text',
                'MESSAGE' => "Здравствуйте!\n\nНа ваш вопрос: #QUESTION#\n\nОтвет: #ANSWER#\n\nС уважением, администрация сайта"
            ]);
            
            if ($result) {
                AddMessage2Log('Почтовый шаблон FAQ_ANSWER создан, ID: ' . $result);
            } else {
                global $APPLICATION;
                $error = $APPLICATION->GetException();
                AddMessage2Log('Ошибка создания почтового шаблона: ' . ($error ? $error->GetString() : 'неизвестная ошибка'));
            }
        } else {
            AddMessage2Log('Почтовый шаблон FAQ_ANSWER уже существует, ID: ' . $eventMessage['ID']);
        }
        
        return true;
    }
}

// Регистрация обработчика события обновления элемента инфоблока
$eventManager = EventManager::getInstance();

$eventManager->addEventHandler('iblock', 'OnBeforeIBlockElementUpdate', 
    function(&$fields) {
        if (isset($fields['ID']) && Loader::includeModule('iblock')) {
            $elementId = $fields['ID'];
            $element = CIBlockElement::GetByID($elementId)->Fetch();
            if ($element) {
                $GLOBALS['OLD_DETAIL_TEXT_' . $elementId] = $element['DETAIL_TEXT'];
            }
        }
    }
);

$eventManager->addEventHandler('iblock', 'OnAfterIBlockElementUpdate', 
    function($fields) {
        if ($fields['RESULT'] && Loader::includeModule('iblock')) {
            $elementId = $fields['ID'];
            $iblockId = $fields['IBLOCK_ID'];

            // Проверяем, что это нужный инфоблок (faq)
            $iblock = CIBlock::GetByID($iblockId)->Fetch();
            if (!$iblock || $iblock['CODE'] !== 'faq') {
                return;
            }

            // Получаем старое и новое значение DETAIL_TEXT
            $oldDetailText = $GLOBALS['OLD_DETAIL_TEXT_' . $elementId] ?? '';
            $newDetailText = $fields['FIELDS']['DETAIL_TEXT'] ?? '';
            
            // Удаляем временную переменную
            unset($GLOBALS['OLD_DETAIL_TEXT_' . $elementId]);

            // Отправляем письмо только если добавили детальное описание
            if (empty($oldDetailText) && !empty($newDetailText)) {
                // Получаем элемент со свойствами
                $element = CIBlockElement::GetByID($elementId)->Fetch();
                if (!$element) return;
                
                // Получаем свойства элемента
                $dbProps = CIBlockElement::GetProperty($iblockId, $elementId);
                $email = '';
                $question = $element['PREVIEW_TEXT']; // Вопрос из анонса
                
                while ($prop = $dbProps->Fetch()) {
                    if ($prop['CODE'] == 'EMAIL') {
                        $email = $prop['VALUE'];
                    }
                }

                if ($email && !empty($email)) {
                    Event::send([
                        'EVENT_NAME' => 'FAQ_ANSWER',
                        'LID' => 's1',
                        'C_FIELDS' => [
                            'EMAIL' => $email,
                            'QUESTION' => $question ?: 'Вопрос не указан',
                            'ANSWER' => $newDetailText
                        ],
                    ]);
                    AddMessage2Log("Отправлено письмо на email: $email для элемента $elementId");
                }
            }
        }
    }
);

// Создание почтового события и шаблона при запуске
$eventManager->addEventHandler('main', 'OnPageStart', function() {
    createFaqMailEvent();
});