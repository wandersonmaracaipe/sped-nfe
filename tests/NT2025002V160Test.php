<?php

declare(strict_types=1);

namespace NFePHP\NFe\Tests;

use NFePHP\NFe\Make;
use PHPUnit\Framework\TestCase;

/**
 * NT 2025.002 v1.60, etapa 2: gIdentificacaoAdicional (emit/dest), gContranotaPR, cCIBObra, nDPI,
 * gRedBC, vários DFeReferenciado com indRefPerda e gPagAntecipado no item (grupo VD).
 * O XML montado é validado contra o XSD do pacote PL_010i.
 */
class NT2025002V160Test extends TestCase
{
    private const XSD = __DIR__ . '/../schemes/PL_010i/nfe_v4.00.xsd';
    private const CHAVE_A = '35261212345678000195550010000000011000000010';
    private const CHAVE_B = '35261212345678000195550010000000021000000025';

    private function montar(array $emitExtra = [], array $destExtra = [], array $prodExtra = [], array $ibsExtra = [], callable $extras = null, int $finNFe = 1, ?string $tpNFDebito = null): string
    {
        $make = new Make('PL_010i');
        $make->taginfNFe((object) ['versao' => '4.00']);
        $make->tagide((object) [
            'cUF' => '35', 'cNF' => '73829105', 'natOp' => 'VENDA', 'mod' => '55', 'serie' => 1, 'nNF' => 1,
            'dhEmi' => '2026-12-09T10:00:00-03:00', 'tpNF' => 1, 'idDest' => 1, 'cMunFG' => '3550308',
            'tpImp' => 1, 'tpEmis' => 1, 'cDV' => 0, 'tpAmb' => 2, 'finNFe' => $finNFe, 'tpNFDebito' => $tpNFDebito,
            'indFinal' => 1, 'indPres' => 1, 'procEmi' => 0, 'verProc' => '1.0',
        ]);
        $make->tagemit((object) array_merge([
            'CNPJ' => '12345678000195', 'xNome' => 'EMPRESA TESTE', 'IE' => '123456789', 'CRT' => '3',
        ], $emitExtra));
        $make->tagenderEmit((object) [
            'xLgr' => 'Rua Teste', 'nro' => '1', 'xBairro' => 'Centro', 'cMun' => '3550308',
            'xMun' => 'Sao Paulo', 'UF' => 'SP', 'CEP' => '01001000',
        ]);
        $make->tagdest((object) array_merge([
            'CPF' => '12345678909', 'xNome' => 'CLIENTE TESTE', 'indIEDest' => '9',
        ], $destExtra));
        $make->tagenderDest((object) [
            'xLgr' => 'Rua Dest', 'nro' => '2', 'xBairro' => 'Centro', 'cMun' => '3550308',
            'xMun' => 'Sao Paulo', 'UF' => 'SP', 'CEP' => '01001000',
        ]);
        $make->tagprod((object) array_merge([
            'item' => 1, 'cProd' => 'P1', 'cEAN' => 'SEM GTIN', 'xProd' => 'PRODUTO', 'NCM' => '21069090',
            'CFOP' => '5102', 'uCom' => 'UN', 'qCom' => 1, 'vUnCom' => 100.00, 'vProd' => 100.00,
            'cEANTrib' => 'SEM GTIN', 'uTrib' => 'UN', 'qTrib' => 1, 'vUnTrib' => 100.00, 'indTot' => 1,
        ], $prodExtra));
        $make->tagimposto((object) ['item' => 1]);
        $make->tagICMS((object) ['item' => 1, 'orig' => 0, 'CST' => '00', 'modBC' => 3, 'vBC' => 100.00, 'pICMS' => 18.00, 'vICMS' => 18.00]);
        $make->tagPIS((object) ['item' => 1, 'CST' => '07']);
        $make->tagCOFINS((object) ['item' => 1, 'CST' => '07']);
        $make->tagIBSCBS((object) array_merge([
            'item' => 1, 'CST' => '000', 'cClassTrib' => '000001', 'vBC' => 100.00,
            'gIBSUF_pIBSUF' => 0.1000, 'gIBSUF_vIBSUF' => 0.10,
            'gIBSMun_pIBSMun' => 0.0000, 'gIBSMun_vIBSMun' => 0.00,
            'gCBS_pCBS' => 0.9000, 'gCBS_vCBS' => 0.90,
        ], $ibsExtra));
        if ($extras) {
            $extras($make);
        }
        $make->tagtransp((object) ['modFrete' => 9]);
        $make->tagpag((object) ['vTroco' => null]);
        $make->tagdetPag((object) ['tPag' => '01', 'vPag' => 100.00]);

        $xml = $make->getXML();
        $this->assertSame([], $make->getErrors(), 'Erros do Make');

        return $xml;
    }

    /** O XSD exige ds:Signature; para validar só o leiaute, injeta uma assinatura estruturalmente válida. */
    private function validarXsd(string $xml): void
    {
        $dom = new \DOMDocument();
        $dom->loadXML($xml);
        $ds = 'http://www.w3.org/2000/09/xmldsig#';
        $id = $dom->getElementsByTagName('infNFe')->item(0)->getAttribute('Id');
        $sig = $dom->createElementNS($ds, 'Signature');
        $si = $sig->appendChild($dom->createElementNS($ds, 'SignedInfo'));
        $si->appendChild($dom->createElementNS($ds, 'CanonicalizationMethod'))
            ->setAttribute('Algorithm', 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315');
        $si->appendChild($dom->createElementNS($ds, 'SignatureMethod'))
            ->setAttribute('Algorithm', 'http://www.w3.org/2000/09/xmldsig#rsa-sha1');
        $ref = $si->appendChild($dom->createElementNS($ds, 'Reference'));
        $ref->setAttribute('URI', '#' . $id);
        $tr = $ref->appendChild($dom->createElementNS($ds, 'Transforms'));
        $tr->appendChild($dom->createElementNS($ds, 'Transform'))
            ->setAttribute('Algorithm', 'http://www.w3.org/2000/09/xmldsig#enveloped-signature');
        $tr->appendChild($dom->createElementNS($ds, 'Transform'))
            ->setAttribute('Algorithm', 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315');
        $ref->appendChild($dom->createElementNS($ds, 'DigestMethod'))
            ->setAttribute('Algorithm', 'http://www.w3.org/2000/09/xmldsig#sha1');
        $ref->appendChild($dom->createElementNS($ds, 'DigestValue', base64_encode(str_repeat('a', 20))));
        $sig->appendChild($dom->createElementNS($ds, 'SignatureValue', base64_encode('assinatura')));
        $ki = $sig->appendChild($dom->createElementNS($ds, 'KeyInfo'));
        $x5 = $ki->appendChild($dom->createElementNS($ds, 'X509Data'));
        $x5->appendChild($dom->createElementNS($ds, 'X509Certificate', base64_encode('certificado')));
        $dom->documentElement->appendChild($sig);

        libxml_use_internal_errors(true);
        $ok = $dom->schemaValidate(self::XSD);
        $erros = array_map(fn($e) => trim($e->message), libxml_get_errors());
        libxml_clear_errors();
        $this->assertTrue($ok, implode("\n", $erros));
    }

    public function testNotaSemGruposNovosContinuaValida(): void
    {
        $this->validarXsd($this->montar());
    }

    public function testIdentificacaoAdicionalEContranotaNoEmitente(): void
    {
        $xml = $this->montar(['CPFAdicional' => '123.456.789-09', 'cIndOpCN' => 2]);
        $this->assertStringContainsString(
            '<gIdentificacaoAdicional><CPFAdicional>12345678909</CPFAdicional></gIdentificacaoAdicional>'
            . '<gContranotaPR><cIndOpCN>2</cIndOpCN></gContranotaPR></emit>',
            $xml
        );
        $this->validarXsd($xml);
    }

    public function testCibObraEIdentificacaoAdicionalNoDestinatario(): void
    {
        $xml = $this->montar([], ['cCIBObra' => 'ABC123456789', 'CNPJAdicional' => '12.345.678/0001-95']);
        $this->assertStringContainsString(
            '<cCIBObra>ABC123456789</cCIBObra><gIdentificacaoAdicional><CNPJAdicional>12345678000195</CNPJAdicional></gIdentificacaoAdicional></dest>',
            $xml
        );
        $this->validarXsd($xml);
    }

    public function testNDpiNoProduto(): void
    {
        $xml = $this->montar([], [], ['nDPI' => '202600000000123']);
        $this->assertStringContainsString('<NCM>21069090</NCM><nDPI>202600000000123</nDPI><CFOP>', $xml);
        $this->validarXsd($xml);
    }

    public function testReducaoDaBaseDoIbsCbs(): void
    {
        $xml = $this->montar([], [], [], ['gRedBC_vRedBCIBS' => 20.00, 'gRedBC_vRedBCCBS' => 20.00]);
        $this->assertStringContainsString(
            '<vBC>100.00</vBC><gRedBC><vRedBCIBS>20.00</vRedBCIBS><vRedBCCBS>20.00</vRedBCCBS></gRedBC><gIBSUF>',
            $xml
        );
        $this->validarXsd($xml);
    }

    public function testIndBemMovelUsadoDeBemDeCapitalComReducaoDaBase(): void
    {
        foreach (['2', '3'] as $ind) {
            $xml = $this->montar([], [], ['indBemMovelUsado' => $ind], ['gRedBC_vRedBCIBS' => 10.00, 'gRedBC_vRedBCCBS' => 10.00]);
            $this->assertStringContainsString("<indBemMovelUsado>{$ind}</indBemMovelUsado>", $xml);
            $this->validarXsd($xml);
        }
        $this->assertStringContainsString('<indBemMovelUsado>1</indBemMovelUsado>', $this->montar([], [], ['indBemMovelUsado' => true]));
    }

    public function testVariosDfeReferenciadosComIndRefPerda(): void
    {
        $xml = $this->montar([], [], [], [], function (Make $make) {
            $make->tagDFeReferenciado((object) ['item' => 1, 'chaveAcesso' => self::CHAVE_A, 'nItem' => 1, 'indRefPerda' => 3]);
            $make->tagDFeReferenciado((object) ['item' => 1, 'chaveAcesso' => self::CHAVE_B, 'nItem' => 2, 'indRefPerda' => 1]);
        }, 6, '07');
        $this->assertSame(2, substr_count($xml, '<DFeReferenciado>'));
        $this->assertStringContainsString('<nItem>1</nItem><indRefPerda>3</indRefPerda></DFeReferenciado>', $xml);
        $this->assertStringContainsString('<nItem>2</nItem><indRefPerda>1</indRefPerda></DFeReferenciado>', $xml);
        $this->validarXsd($xml);
    }

    public function testPagamentoAntecipadoNoItem(): void
    {
        $xml = $this->montar([], [], [], [], function (Make $make) {
            $make->tagDFeReferenciado((object) ['item' => 1, 'chaveAcesso' => self::CHAVE_A]);
            $make->tagDetPagAntecipado((object) ['item' => 1, 'refNFe' => [self::CHAVE_A, self::CHAVE_B]]);
        });
        $this->assertStringContainsString(
            '</DFeReferenciado><gPagAntecipado><gRefNFe><refNFe>' . self::CHAVE_A . '</refNFe></gRefNFe>'
            . '<gRefNFe><refNFe>' . self::CHAVE_B . '</refNFe></gRefNFe></gPagAntecipado></det>',
            $xml
        );
        $this->validarXsd($xml);
    }
    public function testIdentProdNoProduto(): void
    {
        $xml = $this->montar([], [], ['NCM' => '85171300'], [], function (Make $make) {
            $make->tagIdentProd((object) ['item' => 1, 'tpIdentProd' => '4', 'cIdentProd' => '356938035643809', 'indAutomotor' => 0]);
        });
        $this->assertStringContainsString('<identProd><tpIdentProd>04</tpIdentProd><cIdentProd>356938035643809</cIdentProd><indAutomotor>0</indAutomotor></identProd>', $xml);
        $this->validarXsd($xml);
    }

    public function testIndTransicao408NaCbs(): void
    {
        $xml = $this->montar([], [], [], ['gCBS_pCBS' => 0, 'gCBS_vCBS' => 0, 'gCBS_indTransicao408' => '1']);
        $this->assertStringContainsString('<pCBS>0.0000</pCBS><indTransicao408>1</indTransicao408>', $xml);
        $this->validarXsd($xml);
    }

    public function testEstornoDeCreditoComDataDaPerda(): void
    {
        $xml = $this->montar([], [], ['CFOP' => '5927'], [], function (Make $make) {
            $make->taggEstornoCred((object) ['item' => 1, 'vIBSEstCred' => 0.10, 'vCBSEstCred' => 0.90, 'dPerda' => '2027-01-05']);
        }, 6, '07');
        $this->assertStringContainsString('<gEstornoCred><vIBSEstCred>0.10</vIBSEstCred><vCBSEstCred>0.90</vCBSEstCred><dPerda>2027-01-05</dPerda></gEstornoCred>', $xml);
        $this->validarXsd($xml);
    }

    public function testCreditoPresumidoComDeclaracaoDePagamento(): void
    {
        $dec = 'Declaro, para fins de apropriacao do credito presumido solicitado, relativo a operacao registrada no documento fiscal eletronico: I - ja ter efetuado o pagamento integral do valor da operacao ao fornecedor, nos termos do art. 126, paragrafo 5o, II, da Lei Complementar no 214, de 16 de janeiro de 2025; II - estar ciente de que a prestacao de declaracao falsa sujeita-me as penalidades administrativas e sancoes penais previstas na legislacao, sem prejuizo do estorno do credito indevidamente apropriado com os acrescimos legais.';
        $xml = $this->montar([], [], [], [], function (Make $make) use ($dec) {
            $make->taggCredPresOper((object) ['item' => 1, 'vBCCredPres' => 100, 'cCredPres' => '04', 'xDecPag' => $dec,
                'ibs_pCredPres' => 1, 'ibs_vCredPres' => 1, 'cbs_pCredPres' => 1, 'cbs_vCredPres' => 1]);
        });
        $this->assertStringContainsString('<cCredPres>04</cCredPres><xDecPag>' . $dec . '</xDecPag>', $xml);
        $this->validarXsd($xml);
    }
}
