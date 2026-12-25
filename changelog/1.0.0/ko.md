---
status: published
version: 1.0.0
date: 2026-12-25
title: SDK 1.0용 앱 생성
description: 새 앱에 Laravel 및 React SDK 1.x를 적용합니다.
---

**SDK 지원 변경 예정** — 곧 Laravel SDK와 React SDK 모두 1.0 이상만 지원합니다. 0.x 지원 종료일과 전환 일정은 별도로 공지합니다. [SDK 사용 시작하기](https://developers.nexia.to/ko/docs/app-sdk-overview)

Devtools 1.0으로 생성한 앱은 Laravel 및 React SDK `^1.0`을 요구합니다. 기존 앱에 적용하기 전에 호출부를 전환하고 Core와 PHP 런타임의 1.0 지원을 확인하세요.

`make:resource Request`로 생성하는 컨트롤러에서 HTTP 요청과 `Request` 모델 및 경로 매개변수의 이름 충돌을 해결했습니다. 기본 실행 시 기존 컨트롤러 파일은 유지됩니다.
