# Encapsulamento em PHP

Encapsulamento é controlar quem pode ler ou alterar propriedades e métodos de uma classe, protegendo o estado interno contra alterações inválidas ou diretas demais. Este guia explica as visibilidades, o uso de get e set, como duas classes conversam sem expor o estado uma da outra e um exemplo com vários arquivos.

Os arquivos [ContaBancaria.php](ContaBancaria.php) e [Cliente.php](Cliente.php), desta mesma pasta, mostram a conversa entre duas classes em código executável.

## Sumário

1. [O que é encapsulamento](#1-o-que-é-encapsulamento)
2. [Visibilidades: private, public e protected](#2-visibilidades-private-public-e-protected)
    - [Nota sobre o padrão](#nota-sobre-o-padrão)
3. [Get e set na prática](#3-get-e-set-na-prática)
4. [Como duas classes conversam](#4-como-duas-classes-conversam)
5. [Exemplo com múltiplos arquivos: Faculdade e Palmer](#5-exemplo-com-múltiplos-arquivos-faculdade-e-palmer)
    - [Arquivo 1: app/Models/Estudante.php](#arquivo-1-appmodelsestudantephp)
    - [Arquivo 2: app/Models/EstudanteBolsista.php](#arquivo-2-appmodelsestudantebolsistaphp-demonstra-protected)
    - [Arquivo 3: public/index.php](#arquivo-3-publicindexphp-código-externo-usando-as-classes)
6. [Resumo](#6-resumo)

## 1. O que é encapsulamento

Pense em um caixa eletrônico. Os botões de sacar, depositar e consultar saldo são a parte pública: qualquer pessoa usa. O cofre e o sistema interno ficam fechados: só o próprio equipamento acessa. Você opera o caixa sem conhecer o que acontece lá dentro, e o equipamento garante que as regras sejam cumpridas.

Em um projeto real, cada classe costuma ficar em seu próprio arquivo (`Estudante.php`, `EstudanteBolsista.php`, `index.php`), e o autoloader (via Composer e PSR-4) ou o `require` conecta as partes.

O diagrama abaixo mostra a mesma ideia. O círculo externo representa o acesso de fora da classe, onde ficam os elementos `public`. O núcleo interno representa o interior protegido, onde ficam os elementos `private`, que só podem ser manipulados pelos métodos internos autorizados.

<img src="imagens/encapsulamento-acessibilidade.png" alt="Diagrama de encapsulamento: um círculo externo verde com métodos e atributos públicos, acessíveis, e um núcleo laranja com métodos e atributos privados, inacessíveis de fora" width="100%">

*Figura 1: Acessibilidade de métodos e atributos. Na parte externa, os elementos públicos são acessíveis. No núcleo, os elementos privados são inacessíveis de fora da classe.*

## 2. Visibilidades: private, public e protected

Cada propriedade ou método pode ter um destes modificadores:

| Modificador | Dentro da própria classe | Em classes filhas (`extends`) | Fora da classe | Uso típico |
|---|---|---|---|---|
| `private` | Sim | Não | Não | Dados sensíveis e regras internas |
| `public` | Sim | Sim | Sim | Informações da interface, como leitura aberta |
| `protected` | Sim | Sim | Não | Comportamento que a classe pai compartilha com as filhas |

**`private`: dados sensíveis.** A matrícula de um estudante deve ficar `private`, para que ninguém de fora altere a matrícula, o status ou a regra interna sem passar por validação. Um método `public` da própria classe pode ler ou alterar esse dado com controle.

**`public`: informações abertas.** A lista de faculdades marcadas como "amei" pode ser `public`, quando o objetivo é exibi-la na interface sem restrição.

**`protected`: a classe e suas filhas.** Um atributo `protected` é acessível dentro da própria classe e nas classes filhas, mas continua bloqueado para código externo. É útil em classes base quando as subclasses precisam reutilizar ou ajustar um comportamento interno.

### Nota sobre o padrão

Em PHP, métodos declarados sem modificador são `public` por padrão, e propriedades declaradas apenas com `var` também são `public`. O `var` não está obsoleto, mas não é recomendado. Por isso, o ideal é sempre escrever `public`, `protected` ou `private` de forma explícita.

## 3. Get e set na prática

Quando um atributo é `private`, o código de fora da classe não consegue alterá-lo diretamente. Por exemplo, `$estudante->numeroMatricula = "123"` gera erro fatal. Em vez disso, a classe oferece dois métodos `public`:

- **Setter (`set...`):** recebe um valor por parâmetro, pode validar a regra de negócio e atribui o valor ao atributo privado com `$this->atributo = $valor;`.
- **Getter (`get...`):** devolve o valor atual do atributo privado com `return $this->atributo;`.

O exemplo completo, com validação de matrícula, está na [seção 5](#5-exemplo-com-múltiplos-arquivos-faculdade-e-palmer).

## 4. Como duas classes conversam

Uma classe pode guardar a referência de outra e pedir que ela faça o trabalho. No exemplo de [Cliente.php](Cliente.php), o cliente não mexe no saldo. Ele envia pedidos para a [ContaBancaria.php](ContaBancaria.php), que decide se a operação é válida.

| Passo | Quem chama | Método chamado | Quem decide |
|---|---|---|---|
| 1 | `Cliente` | `ContaBancaria::depositar()` | A conta valida o valor e atualiza o saldo |
| 2 | `Cliente` | `ContaBancaria::sacar()` | A conta verifica o saldo antes de subtrair |
| 3 | `Cliente` | `ContaBancaria::getSaldo()` | A conta devolve o valor, sem permitir alteração |

Se o cliente tentar mexer no saldo diretamente, o PHP bloqueia a operação, porque `$saldo` é `private`. Assim, a regra de saldo fica em um único lugar.

## 5. Exemplo com múltiplos arquivos: Faculdade e Palmer

Este exemplo mostra as três visibilidades em uso: `private` para a matrícula, `public` para as faculdades favoritas e `protected` para a instituição, que a classe filha acessa.

### Arquivo 1: app/Models/Estudante.php

A classe guarda a matrícula como `private`, e a leitura e a escrita passam por métodos `public` que validam o valor.

```php
<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;

class Estudante
{
    // Dado sensível de matrícula: protegido fora da classe
    private string $numeroMatricula = '';

    // Visível na própria classe e em classes filhas (ex.: EstudanteBolsista)
    protected string $instituicaoAtual = 'Faculdade Exemplo';

    // Faculdades que o usuário deu "amei"
    public array $faculdadesFavoritas = [];

    public function setNumeroMatricula(string $matricula): void
    {
        $matriculaLimpa = trim($matricula);

        if (strlen($matriculaLimpa) < 6) {
            throw new InvalidArgumentException('Matrícula inválida: deve ter ao menos 6 caracteres.');
        }

        // $this aponta para o objeto atual; $matriculaLimpa veio do parâmetro da função
        $this->numeroMatricula = $matriculaLimpa;
    }

    public function getNumeroMatricula(): string
    {
        return $this->numeroMatricula;
    }

    public function favoritarFaculdade(string $nomeFaculdade): void
    {
        if (!in_array($nomeFaculdade, $this->faculdadesFavoritas, true)) {
            $this->faculdadesFavoritas[] = $nomeFaculdade;
        }
    }
}
```

### Arquivo 2: app/Models/EstudanteBolsista.php (demonstra protected)

A classe filha acessa `$instituicaoAtual` porque ela é `protected`. Um código externo, fora da hierarquia, não conseguiria.

```php
<?php

declare(strict_types=1);

namespace App\Models;

class EstudanteBolsista extends Estudante
{
    public function atualizarInstituicao(string $novaInstituicao): void
    {
        // Permitido porque $instituicaoAtual é protected e esta classe herda de Estudante
        $this->instituicaoAtual = $novaInstituicao;
    }

    public function getInstituicaoAtual(): string
    {
        return $this->instituicaoAtual;
    }
}
```

### Arquivo 3: public/index.php (código externo usando as classes)

O `index.php` está fora das classes. Ele usa apenas o que é `public` e os métodos de acesso.

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/Models/Estudante.php';
require_once __DIR__ . '/../app/Models/EstudanteBolsista.php';

use App\Models\Estudante;
use App\Models\EstudanteBolsista;

$estudante = new Estudante();

// Atributo public: acesso direto funciona
$estudante->favoritarFaculdade('SENAI Sorocaba');
$estudante->faculdadesFavoritas[] = 'Faculdade Alpha';

// Atributo private: acesso direto daria erro fatal; usamos setter e getter
$estudante->setNumeroMatricula('MAT202601');
echo 'Matrícula: ' . $estudante->getNumeroMatricula() . PHP_EOL;

print_r($estudante->faculdadesFavoritas);

$bolsista = new EstudanteBolsista();
$bolsista->atualizarInstituicao('Faculdade Beta');
echo 'Instituição: ' . $bolsista->getInstituicaoAtual() . PHP_EOL;
```

## 6. Resumo

| Conceito | O que faz | Ponto de atenção |
|---|---|---|
| `private` | Esconde o dado ou o método de fora da classe | Use para regras e dados sensíveis |
| `public` | Expõe o que faz parte da interface da classe | Exponha só o necessário |
| `protected` | Libera o acesso para as classes filhas | Use em hierarquias com herança |
| Getter | Lê um atributo privado | Devolve o valor sem permitir alteração direta |
| Setter | Altera um atributo privado com validação | Valide a regra antes de atribuir |
| Conversa entre classes | Uma classe pede à outra por métodos `public` | Não acesse atributos `private` de outra classe |