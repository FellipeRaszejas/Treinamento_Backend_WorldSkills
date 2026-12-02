# Abstração na prática: um computador virtual em PHP

Abstração é o mecanismo que oculta os detalhes internos de um componente e expõe apenas o que ele promete fazer e as regras para usá-lo. Este guia constrói uma CPU e uma memória virtuais em PHP e analisa cada decisão de modelagem sob a ótica da abstração.

## Sumário

1. [Abstração arquitetural](#1-abstração-arquitetural)
2. [Anatomia do computador abstrado e seus contratos](#2-anatomia-do-computador-abstrado-e-seus-contratos)
3. [Implementação em PHP](#3-implementação-em-php)
4. [O que o exemplo revela sobre abstração](#4-o-que-o-exemplo-revela-sobre-abstração)
    - [A. Separação entre representação e modelo](#a-separação-entre-representação-e-modelo)
    - [B. Inversão de dependência e substituibilidade](#b-inversão-de-dependência-e-substituibilidade)
    - [C. Controle de fluxo sem if ou while da linguagem hospedeira](#c-controle-de-fluxo-sem-if-ou-while-da-linguagem-hospedeira)
    - [D. Abstração vs. encapsulamento vs. polimorfismo](#d-abstração-vs-encapsulamento-vs-polimorfismo)
    - [E. Abstrações vazadas (leaky abstractions)](#e-abstrações-vazadas-leaky-abstractions)
5. [Resumo](#resumo)

## 1. Abstração arquitetural

Sem abstração, programar exigiria manipular diretamente níveis de tensão elétrica, temporização de clock, barramentos físicos e endereços brutos de memória a cada linha de código. Com abstração, você cria fronteiras estáveis entre camadas: quem usa um componente não precisa saber como ele funciona por dentro, apenas o que ele promete fazer e quais são suas regras de interação.

No dia a dia, o controle remoto da TV é uma abstração. Ao apertar "volume +", você não precisa saber como o sinal infravermelho é codificado nem como o aparelho aumenta o som. Você conhece apenas o contrato: o botão faz o volume subir.

Um computador real executa instruções em ciclos contínuos de busca, decodificação e execução (*fetch-decode-execute*), movendo dados entre memória e unidade de processamento. Na modelagem arquitetural, é comum contrastar a arquitetura Von Neumann (memória unificada para instruções e dados, com barramentos compartilhados) e a arquitetura Harvard (memórias e barramentos separados para instruções e dados).

<img src="imagens/von-neumann-vs-harvard.png" alt="Comparativo entre a arquitetura Von Neumann, com memória unificada e barramentos compartilhados, e a arquitetura Harvard, com memórias e barramentos separados para instruções e dados" width="100%">

*Figura 1: Von Neumann (à esquerda) usa uma memória única e barramentos compartilhados. Harvard (à direita) usa memórias e barramentos separados para instruções e dados.*

| Característica | Von Neumann | Harvard |
|---|---|---|
| Memória | Única, para instruções e dados | Separada para instruções e dados |
| Barramentos | Compartilhados | Separados |
| Acesso | Sequencial | Simultâneo |
| Uso comum | Computadores de propósito geral | Microcontroladores e processadores de sinais (DSP), com variações |

Para o nosso computador abstrado, adotaremos uma abstração inspirada na Von Neumann: uma memória linear única onde residem tanto instruções quanto dados, acessada por uma CPU por meio de um barramento (*bus*).

Essa escolha demonstra um princípio central de abstração: você escolhe o modelo que atende ao problema e esconde o que não precisa simular. Não simulamos capacitores, portas NAND nem sinais elétricos. Simulamos palavras de memória, registradores, *Program Counter* e *flags*.

## 2. Anatomia do computador abstrado e seus contratos

Para evitar um código monolítico e acoplado, dividimos o computador abstrado em responsabilidades bem definidas. O código usa recursos do PHP 8.2 ou superior.

| Componente | Função |
|---|---|
| `enum OpCode` | Define o conjunto de instruções (*Instruction Set Architecture*, ISA) da máquina. Em vez de strings soltas como `"add"` ou números mágicos espalhados, o enum restringe as operações válidas em tempo de tipo. |
| `readonly class Instruction` | Representa uma instrução decodificada (opcode, operando 1 e operando 2). É imutável depois de criada. |
| `interface MemoryInterface` | Abstrai o armazenamento endereçável. Hoje é um array em memória simulada. Amanhã poderia ser uma memória paginada, persistida em disco ou protegida contra escrita em regiões específicas. |
| `interface BusInterface` | Abstrai a comunicação entre a CPU e outros dispositivos, como memória ou E/S, isolando endereçamento e leitura/escrita. |
| `CpuState` e `Cpu` | Separam o estado da máquina (registradores R0 a R3, `pc`, `zeroFlag`, `halted`) da lógica de execução do ciclo de instrução. |

## 3. Implementação em PHP

O código abaixo implementa um computador abstrado com 4 registradores de propósito geral (R0 a R3), contador de programa (`pc`), flag `zeroFlag`, memória de tamanho configurável, barramento e um programa de exemplo. O programa calcula o fatorial de 5 (5! = 120) usando apenas as instruções de baixo nível da máquina virtual.

```php
<?php

declare(strict_types=1);

namespace AbstractComputer;

use RuntimeException;

enum OpCode: string
{
    case NOP       = 'NOP';       // Sem operação
    case HALT      = 'HALT';      // Para a execução da CPU
    case LOAD_IMM  = 'LOAD_IMM';  // R[op1] = op2 (valor imediato)
    case LOAD_MEM  = 'LOAD_MEM';  // R[op1] = Mem[op2]
    case STORE_MEM = 'STORE_MEM'; // Mem[op1] = R[op2]
    case MOV_REG   = 'MOV_REG';   // R[op1] = R[op2]
    case ADD_REG   = 'ADD_REG';   // R[op1] = R[op1] + R[op2]
    case SUB_IMM   = 'SUB_IMM';   // R[op1] = R[op1] - op2 (atualiza zeroFlag)
    case MUL_REG   = 'MUL_REG';   // R[op1] = R[op1] * R[op2]
    case JMP       = 'JMP';       // pc = op1
    case JZ        = 'JZ';        // se zeroFlag == true, pc = op1
}

readonly class Instruction
{
    public function __construct(
        public OpCode $opCode,
        public int $operand1 = 0,
        public int $operand2 = 0,
    ) {}
}

interface MemoryInterface
{
    public function read(int $address): int;
    public function write(int $address, int $value): void;
    public function size(): int;
}

final class LinearMemory implements MemoryInterface
{
    /** @var array<int, int> */
    private array $cells;

    public function __construct(int $size)
    {
        if ($size <= 0) {
            throw new RuntimeException('Tamanho de memória deve ser maior que zero.');
        }

        $this->cells = array_fill(0, $size, 0);
    }

    public function read(int $address): int
    {
        $this->assertValidAddress($address);
        return $this->cells[$address];
    }

    public function write(int $address, int $value): void
    {
        $this->assertValidAddress($address);
        $this->cells[$address] = $value;
    }

    public function size(): int
    {
        return count($this->cells);
    }

    private function assertValidAddress(int $address): void
    {
        if ($address < 0 || $address >= count($this->cells)) {
            throw new RuntimeException("Falha de segmentação: endereço {$address} fora dos limites.");
        }
    }
}

interface BusInterface
{
    public function readWord(int $address): int;
    public function writeWord(int $address, int $value): void;
}

final readonly class SystemBus implements BusInterface
{
    public function __construct(
        private MemoryInterface $memory,
    ) {}

    public function readWord(int $address): int
    {
        return $this->memory->read($address);
    }

    public function writeWord(int $address, int $value): void
    {
        $this->memory->write($address, $value);
    }
}

final class CpuState
{
    /** @var array<string, int> */
    public array $registers = [
        'R0' => 0,
        'R1' => 0,
        'R2' => 0,
        'R3' => 0,
    ];

    public int $pc = 0;
    public bool $zeroFlag = false;
    public bool $halted = false;
    public int $cycles = 0;

    public function getRegister(int $index): int
    {
        $key = $this->registerKey($index);
        return $this->registers[$key];
    }

    public function setRegister(int $index, int $value): void
    {
        $key = $this->registerKey($index);
        $this->registers[$key] = $value;
    }

    private function registerKey(int $index): string
    {
        $key = "R{$index}";
        if (!array_key_exists($key, $this->registers)) {
            throw new RuntimeException("Registrador inválido: {$key}");
        }
        return $key;
    }
}

final class Cpu
{
    public function __construct(
        private readonly BusInterface $bus,
        private readonly CpuState $state = new CpuState(),
    ) {}

    /**
     * Carrega um programa de instruções na memória a partir de um endereço base.
     * Cada instrução ocupa 3 posições consecutivas: [opCodeOrdinal, operand1, operand2].
     *
     * @param array<int, Instruction> $program
     */
    public function loadProgram(array $program, int $startAddress = 0): void
    {
        $allOpcodes = OpCode::cases();
        $address = $startAddress;

        foreach ($program as $instruction) {
            $opcodeIndex = array_search($instruction->opCode, $allOpcodes, true);
            if ($opcodeIndex === false) {
                throw new RuntimeException('OpCode não registrado.');
            }

            $this->bus->writeWord($address++, $opcodeIndex);
            $this->bus->writeWord($address++, $instruction->operand1);
            $this->bus->writeWord($address++, $instruction->operand2);
        }

        $this->state->pc = $startAddress;
        $this->state->halted = false;
        $this->state->cycles = 0;
    }

    public function step(): void
    {
        if ($this->state->halted) {
            return;
        }

        // 1. FETCH: busca a instrução apontada pelo Program Counter (PC)
        $instruction = $this->fetch();

        // 2. DECODE & EXECUTE: interpreta o OpCode e aplica o efeito no estado/memória
        $this->execute($instruction);

        $this->state->cycles++;
    }

    public function run(int $maxCycles = 10_000): CpuState
    {
        while (!$this->state->halted) {
            if ($this->state->cycles >= $maxCycles) {
                throw new RuntimeException("Limite de ciclos ({$maxCycles}) excedido: possível loop infinito.");
            }
            $this->step();
        }

        return $this->state;
    }

    private function fetch(): Instruction
    {
        $allOpcodes = OpCode::cases();
        $rawOpcode = $this->bus->readWord($this->state->pc++);
        $operand1  = $this->bus->readWord($this->state->pc++);
        $operand2  = $this->bus->readWord($this->state->pc++);

        if (!isset($allOpcodes[$rawOpcode])) {
            throw new RuntimeException("Opcode inválido na memória: {$rawOpcode}");
        }

        return new Instruction($allOpcodes[$rawOpcode], $operand1, $operand2);
    }

    private function execute(Instruction $instruction): void
    {
        switch ($instruction->opCode) {
            case OpCode::NOP:
                break;

            case OpCode::HALT:
                $this->state->halted = true;
                break;

            case OpCode::LOAD_IMM:
                $this->state->setRegister($instruction->operand1, $instruction->operand2);
                break;

            case OpCode::LOAD_MEM:
                $value = $this->bus->readWord($instruction->operand2);
                $this->state->setRegister($instruction->operand1, $value);
                break;

            case OpCode::STORE_MEM:
                $value = $this->state->getRegister($instruction->operand2);
                $this->bus->writeWord($instruction->operand1, $value);
                break;

            case OpCode::MOV_REG:
                $value = $this->state->getRegister($instruction->operand2);
                $this->state->setRegister($instruction->operand1, $value);
                break;

            case OpCode::ADD_REG:
                $sum = $this->state->getRegister($instruction->operand1)
                     + $this->state->getRegister($instruction->operand2);
                $this->state->setRegister($instruction->operand1, $sum);
                $this->state->zeroFlag = ($sum === 0);
                break;

            case OpCode::SUB_IMM:
                $result = $this->state->getRegister($instruction->operand1) - $instruction->operand2;
                $this->state->setRegister($instruction->operand1, $result);
                $this->state->zeroFlag = ($result === 0);
                break;

            case OpCode::MUL_REG:
                $product = $this->state->getRegister($instruction->operand1)
                         * $this->state->getRegister($instruction->operand2);
                $this->state->setRegister($instruction->operand1, $product);
                $this->state->zeroFlag = ($product === 0);
                break;

            case OpCode::JMP:
                $this->state->pc = $instruction->operand1;
                break;

            case OpCode::JZ:
                if ($this->state->zeroFlag) {
                    $this->state->pc = $instruction->operand1;
                }
                break;
        }
    }
}

// --- Programa de exemplo: calcular 5! (120) e salvar no endereço de memória 200 ---
// Layout na memória: cada instrução ocupa 3 endereços (0, 3, 6, 9, 12, 15, 18, 21).
// R0 = acumulador (resultado = 1)
// R1 = contador (n = 5)
// R2 = constante 1 para decrementar R1

$memory  = new LinearMemory(256);
$bus     = new SystemBus($memory);
$state   = new CpuState();
$cpu     = new Cpu($bus, $state);

$program = [
    // Endereço 0: R0 = 1 (acumulador)
    new Instruction(OpCode::LOAD_IMM, 0, 1),
    // Endereço 3: R1 = 5 (valor inicial de n)
    new Instruction(OpCode::LOAD_IMM, 1, 5),
    // Endereço 6: R2 = 1 (passo de decremento)
    new Instruction(OpCode::LOAD_IMM, 2, 1),

    // Loop (inicia no endereço 9):
    // Endereço 9: R0 = R0 * R1
    new Instruction(OpCode::MUL_REG, 0, 1),
    // Endereço 12: R1 = R1 - 1 (seta zeroFlag se R1 chegar a 0)
    new Instruction(OpCode::SUB_IMM, 1, 1),
    // Endereço 15: se zeroFlag for verdadeiro, pula para o endereço 21 (fim)
    new Instruction(OpCode::JZ, 21, 0),
    // Endereço 18: volta incondicionalmente para o início do loop (endereço 9)
    new Instruction(OpCode::JMP, 9, 0),

    // Fim (endereço 21):
    // Endereço 21: salva R0 na posição de memória 200
    new Instruction(OpCode::STORE_MEM, 200, 0),
    // Endereço 24: encerra a CPU
    new Instruction(OpCode::HALT, 0, 0),
];

$cpu->loadProgram($program, startAddress: 0);
$finalState = $cpu->run();

echo "Ciclos executados: {$finalState->cycles}\n";
echo "Registrador R0 (5!): {$finalState->registers['R0']}\n";
echo "Memória[200]: " . $memory->read(200) . "\n";
```

Saída esperada:

```text
Ciclos executados: 24
Registrador R0 (5!): 120
Memória[200]: 120
```

Os 24 ciclos são: 3 instruções de carga inicial, 4 voltas completas do laço (4 ciclos cada: MUL_REG, SUB_IMM, JZ e JMP), uma última volta em que o JZ desvia (3 ciclos), e as instruções STORE_MEM e HALT.

## 4. O que o exemplo revela sobre abstração

### A. Separação entre representação e modelo

Na memória (`LinearMemory`), tudo é um número inteiro (`int`) em um índice de 0 a 255. Quando `loadProgram()` grava o programa, ela converte cada `Instruction` em três posições numéricas. Quando `fetch()` lê de volta, ela converte esses números em um objeto `Instruction`.

Isso espelha sistemas reais: na RAM não existe "um objeto `MUL_REG`", existem códigos numéricos interpretados pela unidade de decodificação da CPU. A abstração transforma números brutos em conceitos com significado.

### B. Inversão de dependência e substituibilidade

A `Cpu` não depende de `LinearMemory` diretamente. Ela depende de `BusInterface`, que por sua vez depende de `MemoryInterface`. Isso traz ganhos práticos:

- **Testabilidade:** você pode criar um `SpyMemory` ou um `FaultyBus` em testes unitários para simular falha de hardware ou latência sem alterar uma linha de `Cpu`.
- **Extensibilidade:** adicionar *Memory-Mapped I/O* (endereços que, ao serem escritos, imprimem caracteres na tela em vez de apenas guardar um número) exige apenas implementar uma nova `BusInterface` que intercepte certos endereços.

### C. Controle de fluxo sem if ou while da linguagem hospedeira

O cálculo de 5! dentro da máquina virtual não usa `for` ou `while` do PHP durante a execução do programa convidado. O laço acontece exclusivamente pela manipulação do `pc` (*Program Counter*) por meio de `SUB_IMM` (que ajusta `zeroFlag`), `JZ` e `JMP`.

Aqui fica evidente a diferença entre a linguagem hospedeira (PHP, que oferece estruturas de alto nível para implementar a abstração) e a linguagem ou ISA convidada (o nosso conjunto de `OpCode`, que opera por saltos condicionais e registradores).

### D. Abstração vs. encapsulamento vs. polimorfismo

Esses três conceitos costumam ser misturados, mas têm papéis distintos no código:

| Conceito | Papel no computador abstrado | Exemplo no código |
|---|---|---|
| Abstração | Extrair o modelo essencial do domínio e esconder o que é irrelevante. | Modelar uma CPU com R0 a R3, `pc` e `zeroFlag` sem simular transistores ou clocks elétricos. |
| Encapsulamento | Proteger o estado interno e impor invariantes de acesso. | `LinearMemory::$cells` é `private`; qualquer leitura ou escrita passa por `assertValidAddress()`. |
| Polimorfismo | Permitir várias implementações por trás do mesmo contrato. | Trocar `LinearMemory` por outra implementação de `MemoryInterface` sem alterar `SystemBus` ou `Cpu`. |

### E. Abstrações vazadas (leaky abstractions)

Joel Spolsky popularizou a ideia de que todas as abstrações não triviais vazam em algum grau: detalhes do nível inferior acabam aparecendo no nível superior.

No computador abstrado, há pelo menos dois vazamentos claros.

**Endereçamento manual de saltos.** `JZ 21` e `JMP 9` exigem que o programador saiba o endereço exato de cada instrução, pois cada uma ocupa 3 células de memória. Se você inserir uma nova instrução no meio do programa e esquecer de recalcular os endereços 9 e 21, o programa quebra. Um *assembler* ou compilador seria a próxima camada de abstração, criada justamente para esconder esses endereços absolutos por trás de *labels*.

**Limite de memória e de ciclos.** A ideia de memória infinita vaza quando `LinearMemory` tem tamanho fixo e lança exceção fora dos limites. Também vaza quando `run()` impõe `$maxCycles`, para impedir que um bug lógico no programa convidado trave o processo PHP.

## Resumo

| Decisão de modelagem | Abstração criada | Ganho | Vazamento |
|---|---|---|---|
| Modelo de memória | Memória linear única, no estilo Von Neumann | Simplicidade do modelo | Endereços absolutos |
| Conjunto de instruções | `enum OpCode` | Tipagem e operações válidas restritas | Opcodes são índices numéricos na memória |
| Acesso à memória | `BusInterface` e `MemoryInterface` | Testabilidade e troca de implementação | Tamanho fixo gera exceção |
| Execução | `Cpu` com fetch, decode e execute | Ciclo de instrução isolado do estado | Limite de ciclos (`maxCycles`) |