export type HttpMethod = "GET" | "POST";

export type EndpointSpec = {
  name: string;
  path: string;
  method: HttpMethod;
  requiresSession?: boolean;
  description?: string;
};

export type EndpointGroup = Record<string, EndpointSpec>;

export type EndpointRegistry = {
  auth: EndpointGroup;
  profile: EndpointGroup;
  dashboard: EndpointGroup;
  products: EndpointGroup;
  stores: EndpointGroup;
  live: EndpointGroup;
  marketing: EndpointGroup;
  social: EndpointGroup;
  commerce: EndpointGroup;
};
