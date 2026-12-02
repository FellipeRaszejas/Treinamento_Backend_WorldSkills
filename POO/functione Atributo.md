# Classes, visibilidade e tipagem estrita em PHP

Uma classe agrupa dados e comportamentos de um mesmo conceito, e os modificadores `public`, `protected` e `private` controlam quem pode acessar cada parte. Este guia também explica o `declare(strict_types=1)`, que define como o PHP verifica os tipos dos valores.

## Sumário

1. [Função ou classe: qual a diferença](#1-função-ou-classe-qual-a-diferença)
2. [Propriedades, métodos e objetos](#2-propriedades-métodos-e-objetos)
3. [Como saber que um atributo pertence a uma classe](#3-como-saber-que-um-atributo-pertence-a-uma-classe)
4. [Modificadores de acesso](#4-modificadores-de-acesso)
5. [O que é declare(strict_types=1)](#5-o-que-é-declarestrict_types1)
6. [Código de exemplo](#6-código-de-exemplo)
7. [Resumo](#7-resumo)

## 1. Função ou classe: qual a diferença

A função é um bloco de código reutilizável que executa uma ação ou calcula um valor a partir de parâmetros. Ela foca em comportamento e, em geral, não guarda informações entre uma chamada e outra.

A classe é um molde que agrupa dados (propriedades) e comportamentos (métodos) de um mesmo conceito. A partir dela, você cria objetos, e cada objeto mantém o próprio estado ao longo do tempo.

Pense em uma conta bancária. A classe `ContaBancaria` é o molde, com a regra de como uma conta funciona. Cada conta criada a partir dele tem o próprio saldo, e sacar em uma não altera o saldo da outra.

```php
<?php

// Função: bloco reutilizável que calcula e devolve um valor, sem guardar estado
function calcularJuros(float $saldo, float $taxa): float
{
    return $saldo * $taxa;
}

echo calcularJuros(1000.0, 0.01); // 10

// Classe: molde que guarda estado entre chamadas
class Contador
{
    private int $valor = 0; // estado de cada objeto

    public function incrementar(): void
    {
        $this->valor++; // altera o estado do próprio objeto
    }
}

$contador = new Contador();   // cria um objeto a partir do molde
$contador->incrementar();     // o objeto guarda o novo valor
```

| Aspecto | Função | Classe |
|---|---|---|
| O que representa | Uma ação, operação ou cálculo, como `calcularJuros()` | Um molde de entidade ou conceito, como `ContaBancaria` |
| Estado interno | Em geral, não mantém estado entre chamadas (a menos que use `static`) | Mantém estado nas propriedades do objeto, como o `$saldo` |
| Como é usada | Chamada diretamente, como `calcularJuros()` | Instanciada com `new` (`$conta = new ContaBancaria();`), e os métodos são chamados no objeto (`$conta->exibirDados()`) |

## 2. Propriedades, métodos e objetos

Propriedades (atributos) são declaradas dentro da classe. Quem é instanciado é o objeto, criado com `new`. Por isso, dizemos que a classe define as propriedades e o objeto as usa.

Dentro de uma classe, uma função se chama método. Na linguagem, a palavra-chave é `function` nos dois casos, mas quando ela pertence a uma classe, tecnicamente é um método.

```php
<?php

class Produto
{
    public string $nome = 'Caneta'; // propriedade (atributo) declarada na classe
    public float $preco = 2.5;

    public function aplicarDesconto(float $percentual): float // método
    {
        return $this->preco * (1 - $percentual / 100);
    }
}

$produto = new Produto();               // o objeto é criado com new
echo $produto->aplicarDesconto(10);     // 2.25
```

## 3. Como saber que um atributo pertence a uma classe

Existem três sinais claros no código:

1. **Está declarado dentro do bloco `{ ... }` da classe.** Propriedades de instância ficam no corpo da classe, como `public float $saldo = 1500.0;`.
2. **Dentro de um método, é acessado com `$this->`.** O `$this` aponta para o objeto atual em execução. Se você escreve `$saldo` sem `$this->`, o PHP procura uma variável local da função, e não a propriedade do objeto.
3. **Fora da classe, é acessado pela instância.** Se a propriedade for `public`, `$conta->saldo` lê o saldo daquele objeto específico. Cada objeto pode ter valores diferentes.

```php
<?php

class Carro
{
    public string $cor = 'azul'; // declarada dentro da classe

    public function pintar(string $novaCor): void
    {
        $cor = $novaCor;        // ERRADO: cria uma variável local, o atributo não muda
        $this->cor = $novaCor;  // CORRETO: altera a propriedade do objeto
    }
}

$carro = new Carro();
$carro->pintar('vermelho');
echo $carro->cor;               // vermelho (acesso pela instância, porque é public)
```

## 4. Modificadores de acesso

Os modificadores definem quem pode acessar uma propriedade ou um método.

| Modificador | Dentro da própria classe | Em classes filhas | Fora da classe |
|---|---|---|---|
| `public` | Sim | Sim | Sim, por qualquer código que tenha a instância |
| `protected` | Sim | Sim | Não |
| `private` | Sim, somente na classe onde foi declarado | Não | Não |

No dia a dia, um caixa eletrônico funciona assim: o botão de sacar é `public`, qualquer pessoa pode usar. O cofre interno é `private`, e só o próprio equipamento acessa.

```php
<?php

class CaixaEletronico
{
    public function sacar(float $valor): string // public: qualquer código com a instância acessa
    {
        $this->registrarLog();
        $this->verificarCofre($valor);
        return "Saque de {$valor} realizado";
    }

    protected function registrarLog(): void // protected: a classe e as classes filhas acessam
    {
        // registra a operação
    }

    private function verificarCofre(float $valor): void // private: só esta classe acessa
    {
        // confere o valor disponível no cofre
    }
}

$caixa = new CaixaEletronico();
echo $caixa->sacar(100);        // ok: método public
// $caixa->verificarCofre(100); // Erro fatal: método private não pode ser chamado de fora
```

## 5. O que é declare(strict_types=1)

`declare(strict_types=1);` ativa a verificação estrita de tipos no arquivo onde é declarado. Ele deve ficar no topo do arquivo, logo após `<?php`.

Sem `strict_types=1`, o PHP tenta fazer coerção de tipo, ou seja, converte valores automaticamente quando faz sentido. Com `strict_types=1`, o tipo passado precisa corresponder ao tipo esperado. Caso contrário, o PHP lança um `TypeError`.

Considere um método que recebe `float $valor`:

| Valor passado | Sem `strict_types` | Com `strict_types=1` |
|---|---|---|
| `"100.50"` (string) | Aceito e convertido | `TypeError` |
| `100` (inteiro) | Aceito e convertido para `100.0` | Aceito e convertido para `100.0` |

O inteiro é aceito em parâmetro `float` mesmo no modo estrito, porque essa é a única conversão permitida nesse modo. Já a string gera erro.

```php
<?php

declare(strict_types=1); // deve ser a primeira instrução após <?php

function dobrar(float $valor): float
{
    return $valor * 2;
}

echo dobrar(10);       // ok: inteiro aceito em parâmetro float, resultado 20
// echo dobrar("10.5"); // TypeError: string não é aceita em float no modo estrito
```

## 6. Código de exemplo

O código abaixo define a classe `ContaBancaria`, com as propriedades da conta e o método que devolve seus dados.

```php
<?php

declare(strict_types=1);

namespace App;

class ContaBancaria
{
    public string $banco = 'Banco Inter';
    public string $nomeTitular = 'Fellipe Raszejas';
    public string $numeroAgencia = '8278';
    public string $numeroConta = '6568464';
    public float $saldo = 1500.0;

    public function exibirDados(): array
    {
        return [
            'banco' => $this->banco,
            'nomeTitular' => $this->nomeTitular,
            'numeroAgencia' => $this->numeroAgencia,
            'numeroConta' => $this->numeroConta,
            'saldo' => $this->saldo,
        ];
    }
}
```

Cada propriedade é `public`, então pode ser lida de fora. O método `exibirDados()` usa `$this->` para acessar os valores do próprio objeto e devolve um array com eles. O `return` termina com `;`, como exige a sintaxe do PHP.

## 7. Resumo

| Conceito | O que é | Ponto de atenção |
|---|---|---|
| Função | Bloco reutilizável que executa uma ação | Em geral, não guarda estado |
| Classe | Molde que agrupa propriedades e métodos | Cria objetos com `new` |
| Propriedade | Dado declarado na classe | Acessada por `$this->` dentro da classe |
| Método | Função declarada dentro de uma classe | Chamado no objeto, como `$conta->exibirDados()` |
| `public` | Acessível de qualquer lugar com a instância | Use para o que faz parte da interface da classe |
| `protected` | Acessível na classe e nas filhas | Use para o que as classes filhas precisam |
| `private` | Acessível somente na própria classe | Use para detalhes internos |
| `strict_types=1` | Exige tipos exatos no arquivo | Deve ser a primeira instrução após `<?php` |