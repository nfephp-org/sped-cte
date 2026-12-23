<?php

use NFePHP\Common\Certificate;
use NFePHP\Common\Soap\SoapFake;
use NFePHP\CTe\Tools;
use PHPUnit\Framework\TestCase;

class ToolsEventosRTCTest extends TestCase
{
    const CHAVE = '43241106157250000116570010000000751000000001';
    const PROT = '143260000000001';
    const PROT_EVENTO = '143260000000002';

    /** @var Tools */
    private $tools;

    protected function setUp()
    {
        $config = json_encode([
            'atualizacao' => '2026-11-20 00:00:00',
            'tpAmb' => 2,
            'razaosocial' => 'EMITENTE TESTE',
            'siglaUF' => 'RS',
            'cnpj' => '06157250000116',
            'schemes' => 'PL_CTe_400_RTC',
            'versao' => '4.00',
        ]);
        $this->tools = new Tools($config, Certificate::readPfx($this->pfxAutoassinado(), 'teste'));
        $this->tools->loadSoapClass(new SoapFake());
    }

    public function test_sefazVincPgto_atendeAoXsd()
    {
        $this->tools->sefazVincPgto(self::CHAVE, self::PROT, [[
            'nPag' => '1',
            'idTransacao' => 'E123',
            'tpMeioPgto' => '15',
            'CNPJReceb' => '06157250000116',
            'CNPJBasePSP' => '06157250',
        ]]);

        $this->assertDetEventoValido('evVincPgto');
    }

    public function test_sefazCancelaVincPgto_atendeAoXsd()
    {
        $this->tools->sefazCancelaVincPgto(self::CHAVE, self::PROT, self::PROT_EVENTO);

        $this->assertDetEventoValido('evCancVincPgto');
    }

    public function test_sefazEstornaApropriaCredPres_atendeAoXsd()
    {
        $this->tools->sefazEstornaApropriaCredPres(self::CHAVE, self::PROT, self::PROT_EVENTO, 10.5, 0, 2, 3);

        $this->assertDetEventoValido('evEstornoApropCredPres');
        $this->assertSame('211111', $this->valor('tpEvento'));
        $this->assertSame('003', $this->valor('nSeqEvento'));
        $this->assertSame(self::CHAVE . '211110002', $this->valor('idEvento'));
        $this->assertSame('10.50', $this->valor('vCredPresIBS'));
        $this->assertSame('0.00', $this->valor('vCredPresCBS'));
    }

    /** O XSD de eventoCTe nao valida o conteudo de detEvento, entao valida o evento a parte. */
    private function assertDetEventoValido($tag)
    {
        $dom = new \DOMDocument();
        $dom->loadXML($this->tools->lastRequest);
        $evento = new \DOMDocument();
        $evento->appendChild($evento->importNode($dom->getElementsByTagName($tag)->item(0), true));

        libxml_use_internal_errors(true);
        libxml_clear_errors();
        $evento->schemaValidate(__DIR__ . "/../schemes/PL_CTe_400_RTC/{$tag}_v4.00.xsd");
        $erros = array_map(function ($erro) {
            return trim($erro->message);
        }, libxml_get_errors());
        libxml_clear_errors();

        $this->assertSame([], $erros);
    }

    private function pfxAutoassinado()
    {
        $chave = openssl_pkey_new(['private_key_bits' => 2048]);
        $csr = openssl_csr_new(['commonName' => 'EMITENTE TESTE:06157250000116'], $chave);
        $cert = openssl_csr_sign($csr, null, $chave, 1);
        openssl_pkcs12_export($cert, $pfx, $chave, 'teste');

        return $pfx;
    }

    private function valor($tag)
    {
        $dom = new \DOMDocument();
        $dom->loadXML($this->tools->lastRequest);
        $node = $dom->getElementsByTagName($tag)->item(0);

        return $node ? $node->nodeValue : null;
    }
}
