<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Security\EmailVerifier;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Request;

class BaseController extends AbstractController
{
    protected EmailVerifier $emailVerifier;
    protected $app_locales;
    private $localeSwitcher;
    public $translator;

    public function __construct(EmailVerifier $emailVerifier, string $app_locales, LocaleSwitcher $localeSwitcher, 
                                TranslatorInterface $translator, RequestStack $requestStack)
    {
        $this->emailVerifier = $emailVerifier;
        $this->app_locales = $app_locales;
        $this->localeSwitcher = $localeSwitcher;
        $this->translator = $translator;

        $request = $requestStack->getCurrentRequest();

        $session = $requestStack->getSession();

        $locale = $request->query->get('_locale');
            
        $locale_session = $session->get('_locale');

        if (!empty($locale_session))
        {
            $request->setLocale($locale_session);
            $this->localeSwitcher->setLocale($locale_session);
        }

        if (!empty($locale))
        {
            return $this->switchlanguageAction($request, $session, $locale);
        }
    }

    private function switchlanguageAction(Request $request, SessionInterface $session, $locale = 'en')
    {
        $session->set('_locale', $locale);
        $request->query->remove('_locale');
        $request->overrideGlobals();
        return $this->redirect($request->getUri());
    }
}
