<?php

namespace WapplerSystems\SaveAndClose\EventListener;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Routing\Route;
use TYPO3\CMS\Backend\Template\Components\ButtonBar;
use TYPO3\CMS\Backend\Template\Components\ModifyButtonBarEvent;
use TYPO3\CMS\Backend\Template\Components\Buttons\InputButton;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Page\PageRenderer;

final readonly class SaveCloseButtonEventListener
{
    public function __construct(
        private IconFactory $iconFactory,
        private PageRenderer $pageRenderer,
    ) {}

    public function __invoke(ModifyButtonBarEvent $event): void
    {
        // The button relies on FormEngine, which only exists on the record edit routes.
        // Other modules (e.g. the site settings editor) also have a save button but no FormEngine form.
        if (!$this->isRecordEditRoute()) {
            return;
        }

        $buttons = $event->getButtons();
        $buttonBar = $event->getButtonBar();
        $saveButton = $buttons[ButtonBar::BUTTON_POSITION_LEFT][2][0] ?? null;

        if ($saveButton instanceof InputButton) {
            $title = $this->getLanguageService()?->sL(
                'LLL:EXT:core/Resources/Private/Language/locallang_core.xlf:rm.saveCloseDoc'
            ) ?? 'Save and close';

            $saveCloseButton = $buttonBar->makeInputButton()
                ->setName('_saveandclosedok')
                ->setValue('1')
                ->setForm($saveButton->getForm())
                ->setDataAttributes([
                    'js' => 'save-and-close-button',
                ])
                ->setTitle($title)
                ->setIcon($this->iconFactory->getIcon('actions-document-save-close', IconSize::SMALL))
                ->setShowLabelText(true);

            $buttons[ButtonBar::BUTTON_POSITION_LEFT][2][] = $saveCloseButton;
        }

        $this->pageRenderer->loadJavaScriptModule('@save_and_close/form/backend/SaveAndClose.js');

        $event->setButtons($buttons);
    }

    private function isRecordEditRoute(): bool
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        $route = $request instanceof ServerRequestInterface ? $request->getAttribute('route') : null;

        return $route instanceof Route
            && str_starts_with((string)$route->getOption('_identifier'), 'record_edit');
    }

    private function getLanguageService(): ?LanguageService
    {
        return $GLOBALS['LANG'] ?? null;
    }
}