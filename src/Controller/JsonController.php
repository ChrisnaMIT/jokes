<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Fruit;
use App\Entity\Joke;
use App\Entity\JokeCategory;
use App\Repository\CategoryRepository;
use App\Repository\FruitRepository;
use App\Repository\JokeCategoryRepository;
use App\Repository\JokeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[Route('/api')]
class JsonController extends AbstractController
{
    #[Route('/fruits', name: 'app_fruits')]
    public function index(FruitRepository $fruitRepository):Response
    {
        $fruits = $fruitRepository->findAll();
        return $this->json($fruits, 200, [], ['groups' => ['read-fruits']]);
    }


    #[Route('/fruit/{id}', name: 'app_fruit', methods: ['GET'])]
    public function show(Fruit $fruit): Response
    {
        return $this->json($fruit, 200, [], ['groups' => ['read-fruit']]);
    }

    #[Route('/fruit/new/{idCategory}', name: 'app_api_fruit_new', methods: ['POST'])]
    public function new(CategoryRepository $categoryRepository, $idCategory, EntityManagerInterface $manager, Request $request, SerializerInterface $serializer): Response
    {
        $category = $categoryRepository->find($idCategory);

        if(!$category) {
            return $this->json("not found", 403);
        }

        $fruit = $serializer->deserialize($request->getContent(), Fruit::class, 'json');

        $fruit->setCategory($category);
        $manager->persist($fruit);
        $manager->flush();
        return $this->json($fruit, 200, [], ['groups' => ['read-fruit']]);

    }

    #[Route('/testhttp', name: 'test_http', methods: ['GET'])]
    public function test(HttpClientInterface $httpClient, SerializerInterface $serializer, Request $request, EntityManagerInterface $manager, JokeCategoryRepository $categoryRepository, JokeRepository $jokeRepository): Response
    {
        $response = $httpClient->request(
            'GET',
            'https://api.chucknorris.io/jokes/categories/'
        );

        $categories =$response->toArray();
        foreach ($categories as $category) {
            $cate = new JokeCategory();
            $cate->setName($category);
            $manager->persist($cate);
        }
        $manager->flush();

        $categories = $categoryRepository->findAll();
        foreach ($categories as $category) {
            for($i=0; $i<10; $i++){
                $response = $httpClient->request(
                    'GET',
                    'https://api.chucknorris.io/jokes/random?category='.$category->getName()
                );


                $joke = new Joke();
                $joke->setValue($response->toArray()["value"]);
                $joke->setJokeCategory($category);
                $manager->persist($joke);


            }
        }

        $manager->flush();

        return $this->json($jokeRepository->findAll(), 200, [], ['groups' => ['read-joke']]);
    }

}

