<?php

namespace App\Service\Category;

use App\Dto\Category\CategoryDto;
use App\Entity\Category\Category;
use App\Exception\ResourceInUseException;
use App\Exception\ResourceNotFoundException;
use App\Exception\ValidationException;
use App\Repository\Book\BookRepository;
use App\Repository\Category\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class CategoryService
{
    public function __construct(
        private readonly CategoryRepository $categoryRepository,
        private readonly BookRepository $bookRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator,
    ) {
    }

    /**
     * @return list<Category>
     */
    public function list(): array
    {
        return $this->categoryRepository->findBy([], ['name' => 'ASC']);
    }

    public function get(int $id): Category
    {
        return $this->categoryRepository->find($id)
            ?? throw ResourceNotFoundException::forEntity('Category', $id);
    }

    public function create(CategoryDto $dto): Category
    {
        $category = new Category();
        $this->apply($category, $dto);
        $this->save($category);

        return $category;
    }

    public function update(int $id, CategoryDto $dto): Category
    {
        $category = $this->get($id);
        $this->apply($category, $dto);
        $this->save($category);

        return $category;
    }

    public function delete(int $id): void
    {
        $category = $this->get($id);

        if ($this->bookRepository->count(['category' => $category]) > 0) {
            throw new ResourceInUseException('Category has books and cannot be deleted.');
        }

        $this->entityManager->remove($category);
        $this->entityManager->flush();
    }

    private function apply(Category $category, CategoryDto $dto): void
    {
        if (null !== $dto->name) {
            $category->setName($dto->name);
        }
        if (null !== $dto->description) {
            $category->setDescription($dto->description);
        }
    }

    private function save(Category $category): void
    {
        // Entity-level checks such as #[UniqueEntity] on the name.
        $violations = $this->validator->validate($category);
        if (\count($violations) > 0) {
            throw new ValidationException($violations);
        }

        $this->entityManager->persist($category);
        $this->entityManager->flush();
    }
}
