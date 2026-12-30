<?php

namespace ByTIC\Auth\Models\Users\Traits\Authentication;

use ByTIC\Auth\Models\Users\Resolvers\UsersResolvers;
use ByTIC\Auth\Models\Users\Traits\AbstractUserTrait as User;
use ByTIC\Auth\Utility\Encoder;
use Nip\HelperBroker;
use Nip\Http\Request;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

/**
 * Class AuthenticationUserTrait
 * @package ByTIC\Common\Records\Users\Authentication
 *
 *
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property string $password
 * @property string $email
 * @property string $salt
 * @property string $last_login
 *
 * @property string $new_password
 *
 * @method AuthenticationUsersTrait getManager()
 */
trait AuthenticationUserTrait
{
    protected $authenticated = false;

    /**
     * @deprecated Use getPasswordHelper() on the users manager.
     */
    public function getPasswordHelper()
    {
        return HelperBroker::instance()->getByName('Passwords');
    }

    /**
     * Authenticate user from request
     *
     * @param array $incomingRequest
     * @return bool|null
     */
    public function authenticate($incomingRequest = [])
    {
        $authRequest = new Request();

        $authRequest->request->set(
            '_username',
            $this->getManager()->getTable() . UsersResolvers::SEPARATOR
            . ($incomingRequest ? clean($incomingRequest['email']) : $this->email)
        );
        $authRequest->request->set(
            '_password',
            $incomingRequest ? clean($incomingRequest['password']) : $this->password
        );

        try {
            $response = \auth()->authenticateRequest($authRequest);

            $token = \auth()->currentToken();
            if ($token) {
                $user = $token->getUser();
                if ($user) {
                    $this->writeData($user->toArray());
                    $this->doAuthentication();
                }
            }
        } catch (AuthenticationException $exception) {
        }

        return $this->authenticated();
    }

    public function doAuthentication()
    {
        /** @noinspection PhpUndefinedConstantInspection */
        $this->last_login = date('Y-m-d');
        $this->save();

        $this->authenticated(true);
        $manager = $this->getManager();
        $manager->setAndSaveCurrent($this);
        if (method_exists($manager, 'setCurrentRemembered')) {
            $manager->setCurrentRemembered(false);
        }
    }

    /**
     * @param null $value
     * @return bool|null
     */
    public function authenticated($value = null)
    {
        if (!is_null($value)) {
            $this->authenticated = $value;
        }

        return $this->authenticated;
    }

    /**
     * @return $this
     */
    public function deauthenticate()
    {
        $this->getManager()->setAndSaveCurrent(null);

        $this->authenticated(false);

        return $this;
    }

    /**
     * @return $this
     */
    public function register()
    {
        $this->new_password = $this->password;

        $this->hashPassword();
        $this->insert();

        return $this;
    }

    /**
     * @param null|string $newPassword
     * @return string
     */
    public function hashPassword($newPassword = null): string
    {
        $newPassword = $newPassword === null ? $this->new_password : $newPassword;
        $hashed = Encoder::encoder()->hashPassword($this, $newPassword);
        $this->password = $hashed;

        return $hashed;
    }

    /**
     * @return $this
     */
    public function generateSalt()
    {
        $this->salt = bin2hex(random_bytes(16));

        return $this;
    }

    /**
     * @param $password
     * @return bool
     */
    public function checkSaltedPassword($password): bool
    {
        return Encoder::encoder()->isPasswordValid($this, $password);
    }

    /**
     * @param array $request
     * @return bool
     */
    public function validatePasswordRecovery($request = [])
    {
        if ($request) {
            $this->email = clean($request['email']);
        }

        if (!$this->email || !valid_email($this->email) || !$this->exists()) {
            return false;
        }

        return true;
    }

    public function recoverPassword()
    {
        /** @var User $user */
        $user = $this->getManager()->findOneByEmail($this->email);
        $this->writeData($user->toArray());

        $this->generatePassword();
        $this->hashPassword();
        $this->update();
        $this->password = $this->new_password;

        $this->sendPasswordMail();
    }

    /**
     * @return $this
     */
    public function generatePassword()
    {
        $characters = 'abcdefghijklmnopqrstuvwxyz0123456789';
        $password = '';
        for ($i = 0; $i < 12; $i++) {
            $password .= $characters[random_int(0, strlen($characters) - 1)];
        }
        $this->new_password = $password;

        return $this;
    }

    /**
     * @return mixed
     */
    abstract public function sendPasswordMail();
}
