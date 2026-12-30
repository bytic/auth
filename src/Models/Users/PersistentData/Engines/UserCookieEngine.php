<?php

namespace ByTIC\Auth\Models\Users\PersistentData\Engines;

use ByTIC\Auth\Models\Users\Traits\Authentication\AuthenticationUserTrait;
use ByTIC\PersistentData\Engines\CookiesEngine;
use Nip\Cookie\Jar as CookieJar;
use Nip\Records\Record;

/**
 * Remembers the user in a cookie: "id:expires.signature".
 *
 * The signature is an HMAC over the id and the expiry time. Its key is made of APP_SECRET and the
 * stored password, so a new password makes older cookies invalid, and a copy of the database is
 * not enough to make a cookie. Set APP_SECRET: without it only the stored password protects the cookie.
 *
 * @package ByTIC\Auth\Models\Users\PersistentData\Engines
 */
class UserCookieEngine extends CookiesEngine
{

    /**
     * @inheritDoc
     */
    protected function generateData()
    {
        $rawData = parent::generateData();
        if (is_string($rawData) && strpos($rawData, ':')) {
            list($id, $password) = explode(":", $rawData);
        } else {
            $id       = $rawData;
            $password = '';
        }

        return ['id' => $id, 'password' => $password];
    }

    /**
     * @param $model
     *
     * @return bool
     */
    protected function validateModelFoundFromData($model)
    {
        $return = parent::validateModelFoundFromData($model);
        if ($return !== true) {
            return $return;
        }
        $data = $this->getData();

        return $this->checkSaltedPassword($model, (string) $data['password']);
    }

    /**
     * @param $data
     *
     * @return bool|int
     */
    protected function parseDataForModelFindParams($data)
    {
        if ( ! is_array($data) || ! isset($data['id']) || empty($data['id'])) {
            return false;
        }

        return intval($data['id']);
    }

    /**
     * @param Record|AuthenticationUserTrait $model
     *
     * @return mixed
     */
    protected function generateDataFromModel($model)
    {
        return $model->id . ':' . $this->sign($model, CookieJar::instance()->newCookie()->getExpiresTime());
    }

    /**
     * @param $model
     * @param $password the part of the cookie after the id
     * @return bool
     */
    protected function checkSaltedPassword($model, $password): bool
    {
        $expires = $this->expiresFrom((string) $password);

        return $expires >= time() && hash_equals($this->sign($model, $expires), $password);
    }

    /**
     * Cut at the dot first: PHP reads "1798668184.7e5" as one number with an exponent.
     */
    private function expiresFrom(string $signed): int
    {
        return (int) explode('.', $signed)[0];
    }

    protected function sign($model, int $expires): string
    {
        $secret = (string) ($_ENV['APP_SECRET'] ?? getenv('APP_SECRET'));
        $payload = $this->getVarName() . ':' . $model->id . ':' . $expires;

        return $expires . '.' . hash_hmac('sha256', $payload, $secret . $model->password);
    }

    /**
     * Sent here and not with Cookie::save(), which leaves out HttpOnly and SameSite.
     */
    protected function saveData($data)
    {
        if (headers_sent()) {
            return;
        }
        $cookie = CookieJar::instance()->newCookie();
        $domain = $cookie->getDomain();
        setcookie($this->getVarName(), $data, [
            'expires' => $this->expiresFrom(explode(':', $data)[1]),
            'path' => $cookie->getPath(),
            'domain' => $domain === 'localhost' ? '' : (string) $domain,
            'secure' => $cookie->isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
