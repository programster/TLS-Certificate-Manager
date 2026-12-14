<?php

/*
 * One auth token, which a service uses to call the API. Only a hash of its secret is kept, so the secret can only be
 * seen once, when the token is created (see createWithNewSecret()).
 */

use Programster\PgsqlObjects\AbstractRecord;
use Programster\PgsqlObjects\CacheMode;
use Programster\PgsqlObjects\TableInterface;

final class AuthTokenRecord extends AbstractRecord
{
    # The longest a name and a description can be, as the auth_token table's columns allow.
    public const int MAX_NAME_LENGTH = 50;
    public const int MAX_DESCRIPTION_LENGTH = 255;

    # How many characters a new secret has: letters and digits, so about 190 bits.

    private string $m_name;
    private string $m_description;
    private AuthTokenLevel $m_level;
    private string $m_tokenHash;
    private int $m_createdAt;
    private ?int $m_lastUsedAt;


    /**
     * Create a token with a new, random secret, and save it.
     *
     * @param string $name - a name to know it by, e.g. the service that will use it, which no other token has.
     *
     * @param string $description - what it's for, or "".
     *
     * @param AuthTokenLevel $level - what it may do.
     *
     * @return NewAuthToken - the token, with its secret, which is never available again.
     *
     * @throws ExceptionInvalidRequest - if the name is empty, or the name or description is too long.
     * @throws ExceptionConflict - if another token already has the name.
     */
    public static function createWithNewSecret(string $name, string $description, AuthTokenLevel $level) : NewAuthToken
    {
        $trimmedName = trim($name);
        $trimmedDescription = trim($description);

        if ($trimmedName === "" || mb_strlen($trimmedName) > self::MAX_NAME_LENGTH)
        {
            $message = "A token's name must be 1 to " . self::MAX_NAME_LENGTH . " characters long.";
            throw new ExceptionInvalidRequest($message, ErrorCodeEnum::INVALID_FIELD);
        }

        if (mb_strlen($trimmedDescription) > self::MAX_DESCRIPTION_LENGTH)
        {
            $message = "A token's description can be at most " . self::MAX_DESCRIPTION_LENGTH . " characters long.";
            throw new ExceptionInvalidRequest($message, ErrorCodeEnum::INVALID_FIELD);
        }

        if (count(AuthTokenTable::getInstance()->loadWhereAnd(['name' => $trimmedName], CacheMode::IGNORE_CACHE)) > 0)
        {
            $message = "An auth token with that name already exists.";
            throw new ExceptionConflict($message, ErrorCodeEnum::AUTH_TOKEN_NAME_TAKEN);
        }

        $secret = TokenSecretLib::generate($level);

        $token = self::createFromArray([
            'name' => $trimmedName,
            'description' => $trimmedDescription,
            'level' => $level->value,
            'token_hash' => password_hash($secret, PASSWORD_DEFAULT),
            'created_at' => time(),
            'last_used_at' => null,
        ]);

        $token->save();
        return new NewAuthToken($token, $secret);
    }


    public function getTableHandler() : TableInterface
    {
        return AuthTokenTable::getInstance();
    }


    /**
     * The token as the API shows it, without its secret's hash.
     * @return array{id: string, name: string, level: int, description: string}
     */
    public function toPublicArray() : array
    {
        return [
            'id' => (string) $this->getId(),
            'name' => $this->m_name,
            'level' => $this->m_level->value,
            'description' => $this->m_description,
        ];
    }


    protected function getAccessorFunctions() : array
    {
        return [
            'name' => function () : string { return $this->m_name; },
            'description' => function () : string { return $this->m_description; },
            'level' => function () : int { return $this->m_level->value; },
            'token_hash' => function () : string { return $this->m_tokenHash; },
            'created_at' => function () : int { return $this->m_createdAt; },
            'last_used_at' => function () : ?int { return $this->m_lastUsedAt; },
        ];
    }


    protected function getSetFunctions() : array
    {
        return [
            'name' => function (string $x) : void { $this->m_name = $x; },
            'description' => function (string $x) : void { $this->m_description = $x; },
            'level' => function (int $x) : void { $this->m_level = AuthTokenLevel::from($x); },
            'token_hash' => function (string $x) : void { $this->m_tokenHash = $x; },
            'created_at' => function (int $x) : void { $this->m_createdAt = $x; },
            'last_used_at' => function (?int $x) : void { $this->m_lastUsedAt = $x; },
        ];
    }


    # Accessors
    public function getName() : string { return $this->m_name; }
    public function getDescription() : string { return $this->m_description; }
    public function getLevel() : AuthTokenLevel { return $this->m_level; }
    public function getTokenHash() : string { return $this->m_tokenHash; }
    public function getCreatedAt() : int { return $this->m_createdAt; }
    public function getLastUsedAt() : ?int { return $this->m_lastUsedAt; }
}
