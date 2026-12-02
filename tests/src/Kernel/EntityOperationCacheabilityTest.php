<?php

declare(strict_types=1);

namespace Drupal\Tests\jsonapi_node_preview_tab\Kernel;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the cacheability of the "JSON" entity operation.
 *
 * @group jsonapi_node_preview_tab
 */
#[Group('jsonapi_node_preview_tab')]
#[RunTestsInSeparateProcesses]
class EntityOperationCacheabilityTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'field',
    'file',
    'jsonapi',
    'jsonapi_node_preview_tab',
    'node',
    'serialization',
    'system',
    'text',
    'user',
  ];

  /**
   * The node to build operations for.
   */
  protected NodeInterface $node;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['node']);

    NodeType::create(['type' => 'article', 'name' => 'Article'])->save();
    $this->node = Node::create(['type' => 'article', 'title' => 'Preview me']);
    $this->node->save();
  }

  /**
   * Builds the module's operations for the node.
   *
   * @return array<string, mixed>
   *   The operations the module adds.
   */
  protected function invokeOperation(CacheableMetadata $cacheability): array {
    $operations = $this->container->get('module_handler')
      ->invoke('jsonapi_node_preview_tab', 'entity_operation', [$this->node, $cacheability]);
    $this->assertIsArray($operations);
    return $operations;
  }

  /**
   * Tests that the operation varies by the user's permissions.
   */
  public function testOperationVariesByPermissions(): void {
    // A user without the permission gets no operation.
    $this->setUpCurrentUser([], ['access content']);
    $cacheability = new CacheableMetadata();
    $this->assertSame([], $this->invokeOperation($cacheability));
    $this->assertContains('user.permissions', $cacheability->getCacheContexts());

    // A user with the permission gets the operation.
    $this->setUpCurrentUser([], ['access content', 'access jsonapi preview tab']);
    $cacheability = new CacheableMetadata();
    $operations = $this->invokeOperation($cacheability);
    $this->assertArrayHasKey('json', $operations);
    $this->assertContains('user.permissions', $cacheability->getCacheContexts());
  }

}
