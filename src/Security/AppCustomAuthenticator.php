<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\SecurityRequestAttributes;
use Symfony\Component\Security\Http\Authenticator\AbstractLoginFormAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\PassportInterface;
use Symfony\Component\Security\Http\Util\TargetPathTrait;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class AppCustomAuthenticator extends AbstractLoginFormAuthenticator
{
    use TargetPathTrait;

    public const LOGIN_ROUTE = 'app_login';

    private $validator;
    private $requestStack;

    public function __construct(private UrlGeneratorInterface $urlGenerator, ValidatorInterface $validator,
                                RequestStack $requestStack)
    {
        $this->validator = $validator;
        $this->requestStack = $requestStack;
    }

    public function authenticate(Request $request): Passport
    {
        $credentials = $request->get('login_form');

        //var_dump($credentials);die;

        $errors = $this->validateCredentials($credentials);
        if (0 === $errors->count())
        {

            
        

        $email = $request->request->all('login_form')['email'];

        $request->getSession()->set(SecurityRequestAttributes::LAST_USERNAME, $email);

        //var_dump($request->request->all('login_form')['token']);die;

        return new Passport(
            new UserBadge($email),
            new PasswordCredentials($request->request->all('login_form')['plainPassword']),
            [
                new CsrfTokenBadge('authenticate', $request->request->all('login_form')['_token']),
            ]
        );
        }
        else
        {
            throw new AuthenticationException();
        }
    }

    public function validateCredentials($credentials) {

        $constraints = new Assert\Collection([
            'fields' => [
                'plainPassword' =>
                    new Assert\Sequentially([
                        new Assert\NotBlank([
                            'message' => 'login.plainPassword.not_blank'
                        ]),
                        new Assert\Length([
                            'min' => 6
                        ])
                    ]),
            ],
            'allowExtraFields' => true
        ]);
        $errors = $this->validator->validate(
            $credentials,
            $constraints
        );
    
        $session = $this->requestStack->getSession();

        //var_dump($errors->count());die;

        if (0 !== $errors->count()) {
            $session->set('login-errors', $errors);
        } else {
            $session->remove('login-errors');
        }
    
        return $errors;
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        if ($targetPath = $this->getTargetPath($request->getSession(), $firewallName)) {
            return new RedirectResponse($targetPath);
        }
 
        // For example:
        return new RedirectResponse($this->urlGenerator->generate('home'));
        // throw new \Exception('TODO: provide a valid redirect inside '.__FILE__);
    }

    protected function getLoginUrl(Request $request): string
    {
        return $this->urlGenerator->generate(self::LOGIN_ROUTE);
    }
}
