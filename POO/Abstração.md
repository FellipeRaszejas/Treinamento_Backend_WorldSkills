# Abstração na POO

Na programação orientada a objetos (POO), abstração é representar no código apenas os dados e comportamentos de um objeto que importam para o problema, escondendo a complexidade interna atrás de métodos claros, interfaces ou classes abstratas. Este guia mostra como esse princípio aparece em PHP.

## Sumário

1. [Conceito](#1-conceito)
2. [Exemplo do dia a dia](#2-exemplo-do-dia-a-dia)
3. [Os quatro pilares da POO](#3-os-quatro-pilares-da-poo)
4. [Como a abstração aparece em PHP](#4-como-a-abstração-aparece-em-php)
    - [Esconder regras atrás de métodos expressivos](#esconder-regras-atrás-de-métodos-expressivos)
    - [Interface e abstract class](#interface-e-abstract-class)
5. [Exemplo em PHP](#5-exemplo-em-php)
6. [Resumo](#resumo)

## 1. Conceito

Na POO, abstração significa representar no código apenas os dados e comportamentos de um objeto que importam para o contexto do problema. A complexidade interna fica escondida atrás de métodos claros, interfaces ou classes abstratas.

Enquanto o computador virtual do guia principal simula uma arquitetura inteira, na POO o foco é o objeto individual e o contrato que ele oferece a quem o chama.

## 2. Exemplo do dia a dia

Pense em um carro. Para dirigir, você usa o volante, os pedais e o botão *Start*. Você não precisa saber como a injeção de combustível ou a ignição funcionam. O motor fica escondido, e os controles são a interface com que você interage.

## 3. Os quatro pilares da POO

<img src="imagens/pilares-da-poo.png" alt="Quatro pilares da POO: encapsulamento, representado por uma cápsula com engrenagens internas; abstração, representada por um volante e um botão Start na frente de um motor transparente; herança, representada por um cubo base com variações; e polimorfismo, representado por um botão play que aponta para áudio, vídeo e documento" width="100%">

*Figura 2: Os quatro pilares da POO. Imagem gerada com Google AI.*

A abstração trabalha junto com outros três pilares. A tabela resume a ideia de cada um.

| Pilar | Ideia central | Analogia |
|---|---|---|
| Encapsulamento | Proteger o estado interno e expor apenas o necessário | Cápsula com engrenagens dentro |
| Abstração | Mostrar só o que importa e esconder a complexidade | Volante e botão *Start*, com o motor escondido |
| Herança | Criar classes novas reaproveitando outras | Um cubo base e suas variações |
| Polimorfismo | Tratar objetos diferentes pelo mesmo contrato | Um botão *play* que toca áudio ou vídeo |

## 4. Como a abstração aparece em PHP

### Esconder regras atrás de métodos expressivos

Em vez de expor atributos soltos ou obrigar o código externo a calcular tudo na mão, o objeto oferece operações com sentido de domínio. Por exemplo, `sacar($valor)` é mais claro do que manipular saldo e taxas espalhados pelo código.

### Interface e abstract class

Uma `interface` define o que uma classe deve fazer, mostrando apenas a assinatura dos métodos, sem dizer como. Uma `abstract class` mistura comportamento comum já implementado com métodos abstratos, que as subclasses são obrigadas a detalhar.

| Característica | `interface` | `abstract class` |
|---|---|---|
| O que define | Assinatura dos métodos (o que deve ser feito) | Métodos com implementação comum e métodos abstratos |
| Código de método | Não tem | Pode ter |
| Herança | Uma classe pode implementar várias interfaces | Uma classe pode estender apenas uma classe abstrata |
| Quando usar | Classes diferentes precisam cumprir o mesmo contrato | Classes relacionadas compartilham código |

## 5. Exemplo em PHP

O código abaixo modela um sistema de pagamento. Diferente do computador virtual, aqui não simulamos hardware. Modelamos conceitos de negócio (`GatewayPagamento`, `PagamentoPix` e `PagamentoCartao`), e o restante do sistema depende apenas da abstração `GatewayPagamento`.

```php
<?php

declare(strict_types=1);

interface GatewayPagamento
{
    public function cobrar(float $valor): bool;
}

abstract class PagamentoBase implements GatewayPagamento
{
    protected function validarValor(float $valor): void
    {
        if ($valor <= 0) {
            throw new InvalidArgumentException('Valor deve ser maior que zero.');
        }
    }
}

final class PagamentoPix extends PagamentoBase
{
    public function cobrar(float $valor): bool
    {
        $this->validarValor($valor);
        // Detalhes internos (gerar QR Code, chamar API do banco) ficam escondidos aqui
        return true;
    }
}

final class PagamentoCartao extends PagamentoBase
{
    public function cobrar(float $valor): bool
    {
        $this->validarValor($valor);
        // Detalhes internos (tokenização, antifraude, adquirente) ficam escondidos aqui
        return true;
    }
}

function finalizarPedido(GatewayPagamento $gateway, float $total): void
{
    // Quem chama só sabe que existe cobrar(), sem saber se é Pix ou Cartão
    $gateway->cobrar($total);
}
```

O que cada parte faz:

- `GatewayPagamento` é o contrato. Ele exige o método `cobrar()`, mas não diz como a cobrança acontece.
- `PagamentoBase` é a classe abstrata. Ela reúne a validação comum, `validarValor()`, para que as subclasses não repitam essa regra.
- `PagamentoPix` e `PagamentoCartao` implementam o contrato cada uma à sua maneira, e os detalhes ficam escondidos dentro delas.
- `finalizarPedido()` recebe qualquer `GatewayPagamento`. Ela só chama `cobrar()`, sem saber qual forma de pagamento está sendo usada.

**Observação:** o código usa `float` para valores monetários, como enviado. Em sistemas reais, isso costuma ser evitado, porque o `float` tem imprecisão de arredondamento. Prefira guardar valores em centavos (inteiros) ou usar um tipo decimal exato.

## Resumo

| Elemento | Função | Quando usar |
|---|---|---|
| Método expressivo (ex.: `sacar()`) | Esconde regras internas e expõe uma operação com sentido de domínio | Sempre que o código externo não deveria conhecer os detalhes |
| `interface` | Define o contrato, sem implementação | Quando classes diferentes precisam fazer a mesma coisa |
| `abstract class` | Reúne código comum e deixa partes obrigatórias para as subclasses | Quando classes relacionadas compartilham comportamento |
| Classe concreta (ex.: `PagamentoPix`) | Implementa os detalhes de fato | Quando existe um comportamento específico a ser entregue |