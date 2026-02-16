import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import FilmDetail from '@/components/FilmDetail.vue';
import type { SwapiFilm } from '@/types';
import axios from 'axios';

const mockFilm: SwapiFilm = {
  uid: '1',
  title: 'A New Hope',
  episode_id: 4,
  opening_crawl: 'It is a period of civil war. Rebel spaceships, striking from a hidden base, have won their first victory against the evil Galactic Empire.',
  director: 'George Lucas',
  producer: 'Gary Kurtz, Rick McCallum',
  release_date: '1977-05-25',
  url: 'https://www.swapi.tech/api/films/1',
};

describe('FilmDetail', () => {
  describe('Modal Visibility', () => {
    it('should not render modal when isOpen is false', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: false,
        },
      });

      expect(wrapper.find('.fixed.inset-0').exists()).toBe(false);
    });

    it('should render modal when isOpen is true', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      expect(wrapper.find('.fixed.inset-0').exists()).toBe(true);
      wrapper.unmount();
    });
  });

  describe('Film Information Display', () => {
    it('should display film title in header', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      expect(wrapper.text()).toContain('A New Hope');
      wrapper.unmount();
    });

    it('should display episode number in Details section', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      expect(wrapper.text()).toContain('Episode Number');
      expect(wrapper.text()).toContain('4');
      wrapper.unmount();
    });

    it('should not display episode section when episode_id is missing', () => {
      const filmWithoutEpisode: SwapiFilm = {
        uid: '2',
        title: 'Unknown Film',
        url: 'https://www.swapi.tech/api/films/2',
      };

      const wrapper = mount(FilmDetail, {
        props: {
          film: filmWithoutEpisode,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      expect(wrapper.text()).not.toContain('Episode Number');
      wrapper.unmount();
    });

    it('should display opening crawl', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      expect(wrapper.text()).toContain('It is a period of civil war');
      expect(wrapper.text()).toContain('Opening Crawl');
      wrapper.unmount();
    });

    it('should display director information', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      expect(wrapper.text()).toContain('Director');
      expect(wrapper.text()).toContain('George Lucas');
      wrapper.unmount();
    });

    it('should display producer information', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      expect(wrapper.text()).toContain('Producer');
      expect(wrapper.text()).toContain('Gary Kurtz, Rick McCallum');
      wrapper.unmount();
    });

    it('should display release date', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      expect(wrapper.text()).toContain('Release Date');
      expect(wrapper.text()).toContain('1977-05-25');
      wrapper.unmount();
    });

    it('should handle missing optional attributes gracefully', () => {
      const filmWithMinimalData: SwapiFilm = {
        uid: '3',
        title: 'Minimal Film',
        url: 'https://www.swapi.tech/api/films/3',
      };

      const wrapper = mount(FilmDetail, {
        props: {
          film: filmWithMinimalData,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      expect(wrapper.text()).toContain('Minimal Film');
      expect(wrapper.text()).not.toContain('Opening Crawl');
      expect(wrapper.text()).not.toContain('Director');
      wrapper.unmount();
    });
  });

  describe('Modal Interactions', () => {
    it('should emit close event when header close button is clicked', async () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      const closeButton = wrapper.find('button[aria-label="Close"]');
      await closeButton.trigger('click');

      expect(wrapper.emitted('close')).toBeTruthy();
      expect(wrapper.emitted('close')).toHaveLength(1);
      wrapper.unmount();
    });

    it('should emit close event when footer Close button is clicked', async () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      const closeButtons = wrapper.findAll('button');
      const footerCloseButton = closeButtons.find(btn => btn.text() === 'Close');
      expect(footerCloseButton).toBeDefined();
      
      await footerCloseButton!.trigger('click');

      expect(wrapper.emitted('close')).toBeTruthy();
      expect(wrapper.emitted('close')).toHaveLength(1);
      wrapper.unmount();
    });

    it('should emit close event when clicking backdrop', async () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      const backdrop = wrapper.find('.fixed.inset-0');
      await backdrop.trigger('click.self');

      expect(wrapper.emitted('close')).toBeTruthy();
      wrapper.unmount();
    });

    it('should not emit close when clicking modal content', async () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      const modalContent = wrapper.find('.bg-white.rounded-lg');
      await modalContent.trigger('click');

      expect(wrapper.emitted('close')).toBeFalsy();
      wrapper.unmount();
    });
  });

  describe('Section Organization', () => {
    it('should display Production section', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      expect(wrapper.text()).toContain('Production');
      wrapper.unmount();
    });

    it('should display Details section', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      expect(wrapper.text()).toContain('Details');
      wrapper.unmount();
    });

    it('should display episode number in Details section when available', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      const detailsSection = wrapper.text();
      expect(detailsSection).toContain('Episode Number');
      expect(detailsSection).toContain('4');
      wrapper.unmount();
    });
  });

  describe('Header Styling', () => {
    it('should have simple white header with border', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      const header = wrapper.find('.bg-white.border-b');
      expect(header.exists()).toBe(true);
      expect(header.classes()).toContain('border-gray-200');
      wrapper.unmount();
    });

    it('should display film title in header', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      const header = wrapper.find('.text-2xl.font-bold.text-gray-900');
      expect(header.exists()).toBe(true);
      expect(header.text()).toBe('A New Hope');
      wrapper.unmount();
    });
  });

  describe('Opening Crawl Styling', () => {
    it('should display opening crawl section with title', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      expect(wrapper.text()).toContain('Opening Crawl');
      expect(wrapper.text()).toContain('It is a period of civil war');
      wrapper.unmount();
    });

    it('should display opening crawl text with proper styling', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      const crawlText = wrapper.find('p.text-gray-700.leading-relaxed');
      expect(crawlText.exists()).toBe(true);
      expect(crawlText.text()).toContain('It is a period of civil war');
      wrapper.unmount();
    });
  });

  describe('Teleport Integration', () => {
    it('should use Teleport component for modal rendering', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      // When Teleport is stubbed, content is rendered inline
      expect(wrapper.find('.fixed.inset-0').exists()).toBe(true);
      
      wrapper.unmount();
    });
  });

  describe('Accessibility', () => {
    it('should have aria-label on close button', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      const closeButton = wrapper.find('button[aria-label="Close"]');
      expect(closeButton.exists()).toBe(true);
      expect(closeButton.attributes('aria-label')).toBe('Close');
      wrapper.unmount();
    });

    it('should support keyboard navigation with close button', async () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      const closeButton = wrapper.find('button[aria-label="Close"]');
      expect(closeButton.element.tagName).toBe('BUTTON');
      wrapper.unmount();
    });
  });

  describe('Footer Button Styling', () => {
    it('should have gray close button in footer', () => {
      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      const footerButton = wrapper.find('.bg-gray-600');
      expect(footerButton.exists()).toBe(true);
      expect(footerButton.text()).toBe('Close');
      wrapper.unmount();
    });
  });

  describe('Extended Film Data Fetching', () => {
    beforeEach(() => {
      vi.clearAllMocks();
    });

    afterEach(() => {
      vi.restoreAllMocks();
    });

    it('should fetch extended film data when modal opens', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            title: 'A New Hope',
            characters: [
              'https://www.swapi.tech/api/people/1',
              'https://www.swapi.tech/api/people/2',
            ],
          },
        },
      };

      const axiosGetSpy = vi.spyOn(axios, 'get').mockResolvedValue(mockExtendedResponse);

      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      await flushPromises();

      expect(axiosGetSpy).toHaveBeenCalledWith(
        '/api/v1/swapi/films/1',
        { params: { extended: true } }
      );

      wrapper.unmount();
    });

    it('should not fetch extended data when modal is closed', async () => {
      const axiosGetSpy = vi.spyOn(axios, 'get');

      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: false,
        },
        global: { stubs: { Teleport: true } },
      });

      await flushPromises();

      expect(axiosGetSpy).not.toHaveBeenCalled();

      wrapper.unmount();
    });

    it('should fetch character details from extended film data', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            title: 'A New Hope',
            characters: [
              'https://www.swapi.tech/api/people/1',
              'https://www.swapi.tech/api/people/2',
            ],
          },
        },
      };

      const mockPerson1 = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            url: 'https://www.swapi.tech/api/people/1',
          },
        },
      };

      const mockPerson2 = {
        data: {
          data: {
            uid: '2',
            name: 'C-3PO',
            url: 'https://www.swapi.tech/api/people/2',
          },
        },
      };

      const axiosGetSpy = vi.spyOn(axios, 'get')
        .mockResolvedValueOnce(mockExtendedResponse)
        .mockResolvedValueOnce(mockPerson1)
        .mockResolvedValueOnce(mockPerson2);

      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      await flushPromises();

      expect(axiosGetSpy).toHaveBeenCalledTimes(3);
      expect(axiosGetSpy).toHaveBeenNthCalledWith(2, '/api/v1/swapi/people/1');
      expect(axiosGetSpy).toHaveBeenNthCalledWith(3, '/api/v1/swapi/people/2');

      wrapper.unmount();
    });

    it('should handle errors when fetching extended data', async () => {
      const consoleErrorSpy = vi.spyOn(console, 'error').mockImplementation(() => {});
      const axiosGetSpy = vi.spyOn(axios, 'get').mockRejectedValue(new Error('Network error'));

      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      await flushPromises();

      expect(wrapper.text()).toContain('Failed to load characters data');
      expect(consoleErrorSpy).toHaveBeenCalledWith(
        'Error fetching extended film data:',
        expect.any(Error)
      );

      consoleErrorSpy.mockRestore();
      wrapper.unmount();
    });
  });

  describe('Characters Section Display', () => {
    beforeEach(() => {
      vi.clearAllMocks();
    });

    afterEach(() => {
      vi.restoreAllMocks();
    });

    it('should display Characters section header', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            title: 'A New Hope',
            characters: [],
          },
        },
      };

      vi.spyOn(axios, 'get').mockResolvedValue(mockExtendedResponse);

      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      await flushPromises();

      expect(wrapper.text()).toContain('Characters');

      wrapper.unmount();
    });

    it('should show loading state while fetching characters', async () => {
      let resolvePromise: any;
      const pendingPromise = new Promise((resolve) => {
        resolvePromise = resolve;
      });

      vi.spyOn(axios, 'get').mockReturnValue(pendingPromise as any);

      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      await wrapper.vm.$nextTick();

      expect(wrapper.text()).toContain('Loading characters...');

      resolvePromise({
        data: {
          data: {
            uid: '1',
            title: 'A New Hope',
            characters: [],
          },
        },
      });

      await flushPromises();

      wrapper.unmount();
    });

    it('should display list of characters when data is loaded', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            title: 'A New Hope',
            characters: [
              'https://www.swapi.tech/api/people/1',
              'https://www.swapi.tech/api/people/2',
            ],
          },
        },
      };

      const mockPerson1 = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            url: 'https://www.swapi.tech/api/people/1',
          },
        },
      };

      const mockPerson2 = {
        data: {
          data: {
            uid: '2',
            name: 'C-3PO',
            url: 'https://www.swapi.tech/api/people/2',
          },
        },
      };

      vi.spyOn(axios, 'get')
        .mockResolvedValueOnce(mockExtendedResponse)
        .mockResolvedValueOnce(mockPerson1)
        .mockResolvedValueOnce(mockPerson2);

      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      await flushPromises();

      expect(wrapper.text()).toContain('Luke Skywalker');
      expect(wrapper.text()).toContain('C-3PO');

      wrapper.unmount();
    });

    it('should show no characters message when film has no characters', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            title: 'A New Hope',
            characters: [],
          },
        },
      };

      vi.spyOn(axios, 'get').mockResolvedValue(mockExtendedResponse);

      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      await flushPromises();

      expect(wrapper.text()).toContain('No characters found for this film.');

      wrapper.unmount();
    });

    it('should display error message when character fetching fails', async () => {
      const consoleErrorSpy = vi.spyOn(console, 'error').mockImplementation(() => {});
      
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            title: 'A New Hope',
            characters: ['https://www.swapi.tech/api/people/1'],
          },
        },
      };

      vi.spyOn(axios, 'get')
        .mockResolvedValueOnce(mockExtendedResponse)
        .mockRejectedValueOnce(new Error('Character fetch failed'));

      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      await flushPromises();

      expect(wrapper.text()).toContain('Failed to load some character details');

      consoleErrorSpy.mockRestore();
      wrapper.unmount();
    });
  });

  describe('Character Interaction', () => {
    beforeEach(() => {
      vi.clearAllMocks();
    });

    afterEach(() => {
      vi.restoreAllMocks();
    });

    it('should emit openPerson event when character is clicked', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            title: 'A New Hope',
            characters: ['https://www.swapi.tech/api/people/1'],
          },
        },
      };

      const mockPerson = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            url: 'https://www.swapi.tech/api/people/1',
          },
        },
      };

      vi.spyOn(axios, 'get')
        .mockResolvedValueOnce(mockExtendedResponse)
        .mockResolvedValueOnce(mockPerson);

      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      await flushPromises();

      const characterCards = wrapper.findAll('.cursor-pointer.bg-gray-50');
      expect(characterCards.length).toBeGreaterThan(0);

      await characterCards[0].trigger('click');

      expect(wrapper.emitted('openPerson')).toBeTruthy();
      expect(wrapper.emitted('openPerson')?.[0]).toEqual([mockPerson.data.data]);

      wrapper.unmount();
    });

    it('should emit openPerson with correct character data', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            title: 'A New Hope',
            characters: [
              'https://www.swapi.tech/api/people/1',
              'https://www.swapi.tech/api/people/2',
            ],
          },
        },
      };

      const mockPerson1 = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            url: 'https://www.swapi.tech/api/people/1',
          },
        },
      };

      const mockPerson2 = {
        data: {
          data: {
            uid: '2',
            name: 'C-3PO',
            url: 'https://www.swapi.tech/api/people/2',
          },
        },
      };

      vi.spyOn(axios, 'get')
        .mockResolvedValueOnce(mockExtendedResponse)
        .mockResolvedValueOnce(mockPerson1)
        .mockResolvedValueOnce(mockPerson2);

      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      await flushPromises();

      const characterCards = wrapper.findAll('.cursor-pointer.bg-gray-50');
      expect(characterCards.length).toBe(2);

      // Click second character
      await characterCards[1].trigger('click');

      expect(wrapper.emitted('openPerson')).toBeTruthy();
      expect(wrapper.emitted('openPerson')?.[0]).toEqual([mockPerson2.data.data]);

      wrapper.unmount();
    });

    it('should display person icon for each character', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            title: 'A New Hope',
            characters: ['https://www.swapi.tech/api/people/1'],
          },
        },
      };

      const mockPerson = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            url: 'https://www.swapi.tech/api/people/1',
          },
        },
      };

      vi.spyOn(axios, 'get')
        .mockResolvedValueOnce(mockExtendedResponse)
        .mockResolvedValueOnce(mockPerson);

      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      await flushPromises();

      // Check for person icon SVG
      const svgIcons = wrapper.findAll('svg');
      const personIcon = svgIcons.find(svg => svg.html().includes('M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'));
      expect(personIcon?.exists()).toBe(true);

      wrapper.unmount();
    });

    it('should display arrow icon for each character', async () => {
      const mockExtendedResponse = {
        data: {
          data: {
            uid: '1',
            title: 'A New Hope',
            characters: ['https://www.swapi.tech/api/people/1'],
          },
        },
      };

      const mockPerson = {
        data: {
          data: {
            uid: '1',
            name: 'Luke Skywalker',
            url: 'https://www.swapi.tech/api/people/1',
          },
        },
      };

      vi.spyOn(axios, 'get')
        .mockResolvedValueOnce(mockExtendedResponse)
        .mockResolvedValueOnce(mockPerson);

      const wrapper = mount(FilmDetail, {
        props: {
          film: mockFilm,
          isOpen: true,
        },
        global: { stubs: { Teleport: true } },
      });

      await flushPromises();

      // Check for arrow icon SVG
      const svgIcons = wrapper.findAll('svg');
      const arrowIcon = svgIcons.find(svg => svg.html().includes('M9 5l7 7-7 7'));
      expect(arrowIcon?.exists()).toBe(true);

      wrapper.unmount();
    });
  });
});
