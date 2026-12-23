<?php

use NFePHP\CTe\MakeCTe;
use NFePHP\CTe\MakeCTeSimp;
use PHPUnit\Framework\TestCase;

class MakeDutoviarioTest extends TestCase
{
    public function test_MakeCTe_tagduto_atendeAoXsd()
    {
        $this->assertDuto(new MakeCTe());
    }

    public function test_MakeCTeSimp_tagduto_atendeAoXsd()
    {
        $this->assertDuto(new MakeCTeSimp());
    }

    private function assertDuto($make)
    {
        $std = new \stdClass();
        $std->vTar = 1.5;
        $std->dIni = '2026-12-01';
        $std->dFim = '2026-12-31';
        $this->assertSame([], $this->errosXsd($make->tagduto($std)));

        $opcionais = [
            'dRefPgto' => '2026-12-15',
            'classDuto' => 1,
            'tpContratacao' => 0,
            'codPontoEntrada' => 'PE01',
            'codPontoSaida' => 'PS01',
            'nContrato' => 'CT2026',
        ];
        foreach ($opcionais as $campo => $valor) {
            $std->$campo = $valor;
        }
        $duto = $make->tagduto($std);
        $this->assertSame([], $this->errosXsd($duto));
        foreach ($opcionais as $campo => $valor) {
            $node = $duto->getElementsByTagName($campo)->item(0);
            $this->assertNotNull($node, $campo);
            $this->assertSame((string) $valor, $node->nodeValue);
        }
    }

    private function errosXsd(\DOMElement $duto)
    {
        $xml = $duto->ownerDocument->saveXML($duto);
        $dom = new \DOMDocument();
        $dom->loadXML(str_replace('<duto>', '<duto xmlns="http://www.portalfiscal.inf.br/cte">', $xml));

        libxml_use_internal_errors(true);
        libxml_clear_errors();
        $dom->schemaValidate(__DIR__ . '/../schemes/PL_CTe_400_RTC/cteModalDutoviario_v4.00.xsd');
        $erros = array_map(function ($erro) {
            return trim($erro->message);
        }, libxml_get_errors());
        libxml_clear_errors();

        return $erros;
    }
}
