<?php

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;

class CasService
{
    private bool $initialized = false;

    public function __construct(
        #[Autowire(param: 'casHost')]
        private string $casHost,
        #[Autowire(param: 'casPort')]
        private string $casPort,
        #[Autowire(param: 'casPath')]
        private string $casPath,
        #[Autowire(param: 'casInternalUrl')]
        private string $casInternalUrl = '',
    ) {
    }

    public function init(Request $request): void
    {
        if ($this->initialized) {
            return;
        }

        $url = $request->getScheme().'://'.$request->getHost();

        \phpCAS::client(
            CAS_VERSION_2_0,
            $this->casHost,
            (int) $this->casPort,
            $this->casPath,
            $url,
            false);

        // Ne surcharger QUE l'URL de serviceValidate : elle est appelee par le
        // serveur, depuis le reseau des conteneurs, ou le nom public de l'IdP ne
        // resout pas. L'URL de login doit rester publique (navigateur) et garde
        // le parametre service= que phpCAS construit lui-meme.
        // getServerServiceValidateURL() ajoute service=... a l'URL.
        if ('' !== $this->casInternalUrl) {
            $internalBase = rtrim($this->casInternalUrl, '/').$this->casPath;
            \phpCAS::setServerServiceValidateURL($internalBase.'/serviceValidate');
        }

        \phpCAS::setNoCasServerValidation();

        $this->initialized = true;
    }

    public function logout(Request $request): void
    {
        $this->init($request);

        $url = $request->getScheme().'://'.$request->getHost().$request->getBaseUrl();
        \phpCAS::logoutWithRedirectService($url);
    }
}
