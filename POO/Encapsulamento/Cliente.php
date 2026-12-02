<?php

declare(strict_types=1);

// Carrega a outra classe. Sem isso, o PHP não conhece ContaBancaria.
require_once __DIR__ . '/ContaBancaria.php';

// Cliente não guarda saldo. Ele pede para a conta fazer as operações.
class Cliente
{
    // private: o nome só é lido pelo getNome()
    private string $nome;

    // private: o cliente guarda uma referência à conta, mas não acessa o saldo diretamente
    private ContaBancaria $conta;

    public function __construct(string $nome, ContaBancaria $conta)
    {
        $this->nome = $nome;
        $this->conta = $conta;
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    // public: o cliente apenas repassa o pedido. Quem decide é a ContaBancaria.
    public function receberPagamento(float $valor): void
    {
        $this->conta->depositar($valor);
    }

    // public: o cliente pede o saque; se o saldo não bastar, a conta lança exceção
    public function pagarConta(float $valor): void
    {
        $this->conta->sacar($valor);
    }

    public function consultarSaldo(): float
    {
        return $this->conta->getSaldo();
    }
}

// ---------------------------------------------------------------
// Demonstração: a conversa entre as duas classes
// ---------------------------------------------------------------

$conta = new ContaBancaria('1234-5');
$cliente = new Cliente('Ana', $conta);

echo 'Cliente: ' . $cliente->getNome() . PHP_EOL;

// 1) Cliente -> ContaBancaria::depositar(500.0)
$cliente->receberPagamento(500.0);

// 2) Cliente -> ContaBancaria::sacar(120.0)
$cliente->pagarConta(120.0);

echo 'Saldo: ' . $cliente->consultarSaldo() . PHP_EOL; // 380

// Acesso direto ao saldo daria erro fatal, porque $saldo é private:
// $conta->saldo = 999999;
// Erro: Cannot access private property ContaBancaria::$saldo

// 3) Tentativa de sacar mais do que o saldo: a conta recusa a operação
try {
    $cliente->pagarConta(1000.0);
} catch (RuntimeException $e) {
    echo 'Erro: ' . $e->getMessage() . PHP_EOL; // Erro: Saldo insuficiente.
}

// 4) Tentativa de depositar valor inválido: a validação privada da conta recusa
try {
    $cliente->receberPagamento(-50.0);
} catch (InvalidArgumentException $e) {
    echo 'Erro: ' . $e->getMessage() . PHP_EOL; // Erro: O valor deve ser maior que zero.
}

echo 'Saldo final: ' . $cliente->consultarSaldo() . PHP_EOL; // 380
