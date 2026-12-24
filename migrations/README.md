# Migrations – Controle de Estoque Doce Lembrança

Migrations alinhadas às **models** em `models/`. Use para recriar o banco do zero ou atualizar o schema.

## Tabelas (models → tabelas)

| Model              | Tabela               |
|--------------------|----------------------|
| User               | `user`               |
| UnidadeMedida      | `unidade_medida`     |
| Ingrediente        | `ingrediente`        |
| Receita            | `receita`            |
| ReceitaIngrediente | `receita_ingrediente`|
| MovimentacaoEstoque| `movimentacao_estoque` |
| Producao           | `producao`           |
| Venda              | `venda`              |
| ConviteUsuario     | `convite_usuario`    |
| Gasto              | `gasto`              |
| Encomenda          | `encomenda`          |
| Cliente            | `cliente`            |
| TipoMovimentacao   | `tipo_movimentacao`  |

## Ordem de execução

As migrations rodam na ordem do **nome do arquivo** (timestamp no início):

1. **m260305_164400_create_table_usuario** – Cria tabela `user` (id, username, email, password_hash, auth_key, status, created_at, updated_at, created_by, updated_by).
2. **m260305_164500_create_table_unidade_medida** – Cria `unidade_medida` (id, nome, sigla, categoria, fator_base, flag_del, timestamps, blameable). FK → user.
3. **m260305_164600_create_table_ingrediente** – Cria `ingrediente` (id, nome, unidade_medida_id, estoque_minimo_alerta, custo_medio, flag_del, timestamps, blameable). Sem coluna `estoque_atual` (estoque é calculado por movimentações). FK → unidade_medida, user.
4. **m260305_164700_create_table_receita** – Cria `receita` (id, nome, descricao, flag_del, timestamps, blameable). FK → user.
5. **m260305_164800_create_table_receita_ingrediente** – Cria `receita_ingrediente` (id, receita_id, ingrediente_id, unidade_medida_id, quantidade, timestamps, blameable). FK → receita, ingrediente, unidade_medida, user.
6. **m260305_164900_create_table_movimentacao_estoque** – Cria `movimentacao_estoque` (id, ingrediente_id, tipo_movimento, quantidade, valor_unitario, valor_total, observacao, timestamps, blameable). FK → ingrediente, user.
7. **m260305_165000_create_table_producao** – Cria `producao` (id, receita_id, quantidade, observacao, timestamps, blameable). FK → receita, user.
8. **m260313_120000_alter_producao_add_custos_and_link_movimentacao** – Custos em `producao` e vínculo da movimentação com a produção.
9. **m260319_000000_create_table_convite_usuario** – Cria `convite_usuario`.
10. **m261221_210000_add_venda_receita_producao** – Campos de venda em receita e produção.
11. **m261221_230000_add_compra_por_embalagem** – Embalagens e `flag_despesa` na movimentação.
12. **m261221_235000_receitas_flexiveis** – Tamanhos, jeitos de vender, recheios e a tabela `venda`; converte as receitas existentes.
13. **m261222_100000_simplificar_adicionar** – Parte 1 da simplificação: acrescenta rendimento e preço na receita, datas nos lançamentos, venda ligada à receita, `gasto` e `encomenda`; copia os dados. Não apaga nada.
14. **m261222_110000_simplificar_remover** – Parte 2: remove `receita_tamanho`, `receita_venda`, `producao_opcao` e as colunas sem uso. Para com mensagem se houver receita com mais de um tamanho ou forma de venda, ou com recheio. O `safeDown` recria a estrutura, não os dados: fazer backup antes.
15. **m261222_120000_clientes** – Tabela `cliente`, ligada a `venda` e `encomenda`, e data do sinal (`sinal_data`). Os nomes digitados viram clientes e só então os textos (`venda.observacao`, `encomenda.cliente`) são removidos. O `safeDown` devolve os nomes; telefone, endereço e anotações se perdem.
16. **m261222_130000_tipo_movimentacao** – Tabela fixa `tipo_movimentacao` (compra, já tinha, contagem a mais e a menos, estragou, usado na receita) e `movimentacao_estoque.tipo_movimentacao_id`, no lugar do enum `tipo_movimento` e do `flag_despesa`. O `safeDown` recria os dois campos a partir do tipo.
17. **m261222_140000_tipo_usei** – Tipo de movimentação "Usei". O `safeDown` passa o que foi usado para "Estragou", sem mudar o estoque.
18. **m261222_150000_padrao_id_e_limpeza** – Colunas `<tabela>_id` passam a `id_<tabela>`; saem `producao.observacao`, `user.status` e `valor_unitario`/`observacao` da movimentação. O `safeDown` recria as quatro (o texto original das observações só volta pelo backup). Publicar o código e rodar o `migrate` juntos.
19. **m261223_100000_renovar_auth_key** – Troca a `auth_key` de todos os usuários: quem usava "Lembrar de mim" entra de novo. O `safeDown` não devolve as chaves antigas, que vazaram.

## Nomes de colunas

Coluna que aponta para outra tabela se chama `id_<tabela>`: `id_receita`, nunca `receita_id`. As migrations antigas usam o padrão anterior e não são editadas.

## Recriar o banco (fresh)

Para **apagar todas as tabelas** e rodar as migrations de novo:

```bash
php yii migrate/fresh
```

Com confirmação automática (útil em scripts/CI):

```bash
php yii migrate/fresh --interactive=0
```

## Aplicar migrations normalmente

```bash
php yii migrate
```

## Reverter migrations

Reverter a última:

```bash
php yii migrate/down
```

Reverter todas:

```bash
php yii migrate/down all
```

## Observações

- A model **User** usa a tabela **`user`** (não `usuario`). A migration `create_table_usuario` cria a tabela `user` com as colunas da model.
- **Ingrediente** não possui coluna `estoque_atual`; o estoque é obtido por `getEstoqueAtual()` a partir de `movimentacao_estoque`.
- As tabelas principais têm `created_at`, `updated_at` (integer/timestamp) e, quando aplicável, `created_by`, `updated_by` (FK para `user.id`).
