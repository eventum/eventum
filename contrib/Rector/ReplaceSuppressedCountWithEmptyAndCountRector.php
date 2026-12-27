<?php

declare(strict_types=1);

namespace Eventum\Rector;

use PhpParser\Node;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\Greater;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\ErrorSuppress;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\LNumber;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\CloningVisitor;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

final class ReplaceSuppressedCountWithEmptyAndCountRector extends AbstractRector
{
    public function getNodeTypes(): array
    {
        return [Greater::class];
    }

    public function refactor(Node $node): ?Node
    {
        if (! $node instanceof Greater || ! $node->right instanceof LNumber) {
            return null;
        }

        if ($node->right->value !== 0) {
            return null;
        }

        $suppressedCall = $node->left;
        if (! $suppressedCall instanceof ErrorSuppress) {
            return null;
        }

        $countCall = $suppressedCall->expr;
        if (! $countCall instanceof FuncCall || ! $this->isName($countCall, 'count')) {
            return null;
        }

        if (count($countCall->args) !== 1) {
            return null;
        }

        $argument = $countCall->args[0]->value;

        return new BooleanAnd(
            new BooleanNot(
                new FuncCall(new Name('empty'), [
                    new Node\Arg($this->copyNode($argument)),
                ])
            ),
            new Greater(
                new FuncCall(new Name('count'), [
                    new Node\Arg($this->copyNode($argument)),
                ]),
                new LNumber(0)
            )
        );
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace @count($expr) > 0 with !empty($expr) && count($expr) > 0',
            [
                new CodeSample(
                    'if (@count($data["notify_senders"]) > 0) {}',
                    'if (!empty($data["notify_senders"]) && count($data["notify_senders"]) > 0) {}'
                ),
            ]
        );
    }

    private function copyNode(Node $node): Node
    {
        $traverser = new NodeTraverser();
        $traverser->addVisitor(new CloningVisitor());

        return $traverser->traverse([$node])[0];
    }
}
