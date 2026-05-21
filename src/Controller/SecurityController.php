<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\LoginFormType;
use App\Security\AppCustomAuthenticator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormError;

class SecurityController extends BaseController
{
    #[Route(path: '/login', name: 'app_login')]
    public function login(Request $request, SessionInterface $session,
                        AuthenticationUtils $authenticationUtils,
                        Security $security): Response
    {
        if ($this->getUser())
        {
             return $this->redirectToRoute('home');
        }

        $user = new User();

        $form = $this->createForm(LoginFormType::class, $user);

        $form->handleRequest($request);

        $loginErrors = $request->getSession()->get('login-errors');

        if ($loginErrors) {
            //var_dump('a');die;
            foreach ($loginErrors as $error) {
                $propertyPath = trim($error->getPropertyPath(), '[]');
                $errorMessage = $error->getMessage();
                $form->get($propertyPath)->addError(new FormError($errorMessage));
            }
            $lastUsername = null;
            $error = null;
        }
        else
        {
            // get the login error if there is one
            $error = $authenticationUtils->getLastAuthenticationError();
            // last username entered by the user
            $lastUsername = $authenticationUtils->getLastUsername();
        }

        $request->getSession()->remove('login-errors');

        //var_dump($redirectResponse);die;
        //var_dump($request->isMethod('POST'));die;

        //$redirectResponse = $security->login($user);
        //var_dump($redirectResponse);die;

        //if ($request->isMethod('POST'))
        //{
            //var_dump($redirectResponse);die;
            //$form->handleRequest($request);
            //$redirectResponse = $security->login($user);
            //var_dump($redirectResponse);die;

            /*if ($form->isSubmitted() && $form->isValid())
            {
                $security->login($user);

                return $this->redirectToRoute('home');
            }
        }*/

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername, 
            'error' => $error, 
            'app_name' => $_ENV["APP_NAME"],
            'locales' => $this->app_locales,
            'loginForm' => $form->createView(),
        ]);
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(Security $security): Response
    {
        $response = $security->logout();

        return $this->redirectToRoute('home');
    }
    
    private function switchlanguageAction(Request $request, SessionInterface $session, $locale = 'en')
    {
        $session->set('_locale', $locale);
        $request->query->remove('_locale');
        $request->overrideGlobals();
        return $this->redirect($request->getUri());
    }
}
