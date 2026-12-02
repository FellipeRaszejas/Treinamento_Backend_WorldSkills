<?php

declare(strict_types=1);

// Esta classe guarda o saldo e decide quais operações são válidas.
// Ela não sabe quem é o cliente; quem usa esta classe é a classe Cliente.

class ContaBancaria
{
    // private: só métodos desta classe podem ler ou alterar o saldo
    private float $saldo = 0.0;

    // private: o número da conta não deve ser trocado depois de criado
    private string $numeroConta;

    public function __construct(string $numeroConta)
    {
        $this->numeroConta = $numeroConta;
    }

    // public: ponto de entrada para depositar; a validação acontece aqui dentro
    public function depositar(float $valor): void
    {
        $this->validarValor($valor);
        $this->saldo += $valor;
    }

    // public: ponto de entrada para sacar; a regra de saldo fica protegida aqui
    public function sacar(float $valor): void
    {
        $this->validarValor($valor);

        if ($valor > $this->saldo) {
            throw new RuntimeException('Saldo insuficiente.');
        }

        $this->saldo -= $valor;
    }

    // public: leitura controlada do saldo (somente leitura, não há setter)
    public function getSaldo(): float
    {
        return $this->saldo;
    }

    // public: leitura do número da conta
    public function getNumeroConta(): string
    {
        return $this->numeroConta;
    }

    // private: regra interna. Quem usa a classe não precisa (nem deve) chamar este método.
    private function validarValor(float $valor): void
    {
        if ($valor <= 0) {
            throw new InvalidArgumentException('O valor deve ser maior que zero.');
        }
    }
}
